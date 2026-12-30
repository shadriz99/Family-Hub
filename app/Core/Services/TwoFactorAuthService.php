<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Notifications\TwoFactorOtpNotification;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class TwoFactorAuthService
{
    public const MAX_ATTEMPTS = 5;
    public const OTP_EXPIRY_MINUTES = 10;
    public const NUM_RECOVERY_CODES = 8;

    /**
     * Generates a 6-digit numeric OTP, saves hashed value and expiry, and sends via email notification.
     */
    public function generateAndSendOtp(User $user): string
    {
        $plainOtp = sprintf('%06d', random_int(100000, 999999));

        $user->forceFill([
            'two_factor_otp_code' => Hash::make($plainOtp),
            'two_factor_otp_expires_at' => CarbonImmutable::now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'two_factor_attempts' => 0,
        ])->save();

        $user->notify(new TwoFactorOtpNotification($plainOtp));

        return $plainOtp;
    }

    /**
     * Verifies the provided Email OTP code against the user's stored hashed OTP.
     * Enforces expiration and max 5 attempts limit.
     */
    public function verifyOtp(User $user, string $inputOtp): bool
    {
        $inputOtp = trim($inputOtp);

        if ($user->two_factor_attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if ($user->two_factor_otp_expires_at === null || $user->two_factor_otp_expires_at->isPast()) {
            return false;
        }

        if (empty($user->two_factor_otp_code)) {
            return false;
        }

        if (Hash::check($inputOtp, $user->two_factor_otp_code)) {
            $user->forceFill([
                'two_factor_otp_code' => null,
                'two_factor_otp_expires_at' => null,
                'two_factor_attempts' => 0,
            ])->save();

            return true;
        }

        $user->forceFill([
            'two_factor_attempts' => $user->two_factor_attempts + 1,
        ])->save();

        return false;
    }

    /**
     * Begins TOTP setup by generating and storing an unconfirmed secret + local SVG QR code.
     *
     * @return array{secret: string, otpauth_uri: string, qr_svg: string}
     */
    public function beginTotpSetup(User $user): array
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey(32);

        $user->forceFill([
            'two_factor_totp_secret' => $secret,
            'two_factor_totp_confirmed_at' => null,
        ])->save();

        $issuer = (string) config('app.name', 'Family Hub');
        $otpauthUri = $google2fa->getQRCodeUrl($issuer, $user->email, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(192, 2),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($otpauthUri);

        return [
            'secret' => $secret,
            'otpauth_uri' => $otpauthUri,
            'qr_svg' => $qrSvg,
        ];
    }

    /**
     * Confirms TOTP setup with a valid 6-digit authenticator code.
     * Returns newly generated plain recovery codes (if none existed yet) or empty list if already present;
     * returns null when the code is invalid.
     *
     * @return list<string>|null
     */
    public function confirmTotpSetup(User $user, string $inputCode): ?array
    {
        $secret = $user->two_factor_totp_secret;
        if (! is_string($secret) || $secret === '') {
            return null;
        }

        $google2fa = new Google2FA();
        $cleaned = preg_replace('/\s+/', '', trim($inputCode)) ?? '';

        if ($cleaned === '' || ! (bool) $google2fa->verifyKey($secret, $cleaned, 1)) {
            return null;
        }

        $existingCodes = $user->two_factor_recovery_codes;
        $plainCodes = [];
        $hashedCodes = is_array($existingCodes) && $existingCodes !== [] ? $existingCodes : null;

        if ($hashedCodes === null) {
            $generated = $this->generateRecoveryCodes();
            $plainCodes = $generated['plain'];
            $hashedCodes = $generated['hashed'];
        }

        $user->forceFill([
            'two_factor_email_enabled' => true,
            'two_factor_totp_confirmed_at' => CarbonImmutable::now(),
            'two_factor_method' => 'totp',
            'two_factor_recovery_codes' => $hashedCodes,
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_attempts' => 0,
        ])->save();

        return $plainCodes;
    }

    /**
     * Verifies a 6-digit TOTP authenticator code during login challenge.
     */
    public function verifyTotp(User $user, string $inputCode): bool
    {
        if ($user->two_factor_attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        $secret = $user->two_factor_totp_secret;
        if (! is_string($secret) || $secret === '' || $user->two_factor_totp_confirmed_at === null) {
            return false;
        }

        $google2fa = new Google2FA();
        $cleaned = preg_replace('/\s+/', '', trim($inputCode)) ?? '';

        if ($cleaned !== '' && (bool) $google2fa->verifyKey($secret, $cleaned, 1)) {
            $user->forceFill([
                'two_factor_attempts' => 0,
            ])->save();

            return true;
        }

        $user->forceFill([
            'two_factor_attempts' => $user->two_factor_attempts + 1,
        ])->save();

        return false;
    }

    public function switchTwoFactorMethod(User $user, string $method): bool
    {
        if ($method === 'totp' && ! $user->hasTotpConfigured()) {
            return false;
        }

        if (! in_array($method, ['email', 'totp'], true)) {
            return false;
        }

        $user->forceFill([
            'two_factor_method' => $method,
            'two_factor_attempts' => 0,
        ])->save();

        return true;
    }

    /**
     * Verifies and consumes a single-use recovery code.
     */
    public function verifyRecoveryCode(User $user, string $inputCode): bool
    {
        $normalizedInput = trim(strtoupper($inputCode));
        $hashedCodes = $user->two_factor_recovery_codes;

        if (! is_array($hashedCodes) || empty($hashedCodes)) {
            return false;
        }

        foreach ($hashedCodes as $index => $hashedCode) {
            if (Hash::check($normalizedInput, $hashedCode)) {
                unset($hashedCodes[$index]);

                $user->forceFill([
                    'two_factor_recovery_codes' => array_values($hashedCodes),
                    'two_factor_otp_code' => null,
                    'two_factor_otp_expires_at' => null,
                    'two_factor_attempts' => 0,
                ])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Generates a set of 8 recovery codes formatted as XXXXX-XXXXX.
     *
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public function generateRecoveryCodes(): array
    {
        $plain = [];
        $hashed = [];

        for ($i = 0; $i < self::NUM_RECOVERY_CODES; $i++) {
            $code = sprintf(
                '%s-%s',
                Str::upper(Str::random(5)),
                Str::upper(Str::random(5))
            );
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return [
            'plain' => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Regenerates 8 new recovery codes for a user with active 2FA.
     *
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $codes['hashed'],
        ])->save();

        return $codes['plain'];
    }

    /**
     * Enables Email 2FA for the user, generates and saves 8 hashed recovery codes,
     * and returns the plain recovery codes for one-time display.
     *
     * @return list<string> Plain recovery codes
     */
    public function enableTwoFactor(User $user): array
    {
        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_email_enabled' => true,
            'two_factor_method' => 'email',
            'two_factor_recovery_codes' => $codes['hashed'],
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_attempts' => 0,
        ])->save();

        return $codes['plain'];
    }

    /**
     * Disables all 2FA methods and wipes OTP, TOTP, and recovery code data.
     */
    public function disableTwoFactor(User $user): void
    {
        $user->forceFill([
            'two_factor_email_enabled' => false,
            'two_factor_totp_secret' => null,
            'two_factor_totp_confirmed_at' => null,
            'two_factor_method' => 'email',
            'two_factor_recovery_codes' => null,
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_attempts' => 0,
        ])->save();
    }
}
