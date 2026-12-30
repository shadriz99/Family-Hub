<?php

declare(strict_types=1);

use App\Core\Actions\CreateHousehold;
use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Notifications\NotificationCenter;
use App\Livewire\Settings\HouseholdSettings;
use App\Livewire\Settings\NotificationSettings;
use App\Livewire\Settings\ProfileSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

it('serves dynamic /.well-known/assetlinks.json based on ANDROID_TWA_SHA256_FINGERPRINT', function (): void {
    config()->set('services.android_twa.package_name', 'id.web.digitizer.familyhub');
    config()->set('services.android_twa.sha256_fingerprints', []);

    $this->get('/.well-known/assetlinks.json')
        ->assertOk()
        ->assertExactJson([]);

    $fp = 'AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99:AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99';
    config()->set('services.android_twa.sha256_fingerprints', [$fp]);

    $this->get('/.well-known/assetlinks.json')
        ->assertOk()
        ->assertJsonPath('0.target.package_name', 'id.web.digitizer.familyhub')
        ->assertJsonPath('0.target.sha256_cert_fingerprints.0', $fp);
});

it('supports full TOTP authenticator 2FA setup, login challenge, recovery code regeneration, and active session logout', function (): void {
    Notification::fake();

    $user = User::create([
        'name' => 'TOTP User',
        'email' => 'totp@familyhub.test',
        'password' => 'secret1234',
    ]);
    $household = app(CreateHousehold::class)->handle($user, 'Keluarga TOTP', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($user);
    app(HouseholdContext::class)->use($household);

    // 1. Begin TOTP setup
    $component = Livewire::test(ProfileSettings::class)
        ->set('twoFactorPasswordConfirm', 'secret1234')
        ->call('startTotpSetup')
        ->assertHasNoErrors();

    $secret = $component->get('totpSetupSecret');
    expect($secret)->toBeString()->not->toBeEmpty();
    expect($component->get('totpQrSvg'))->toContain('<svg');

    // 2. Confirm with valid 6-digit TOTP code
    $google2fa = new Google2FA();
    $validCode = $google2fa->getCurrentOtp($secret);

    $component->set('totpConfirmCode', $validCode)
        ->call('confirmTotpSetup')
        ->assertHasNoErrors()
        ->assertSet('twoFactorEnabled', true)
        ->assertSet('totpConfigured', true)
        ->assertSet('twoFactorMethod', 'totp')
        ->assertSet('remainingRecoveryCodesCount', 8);

    // 3. Regenerate recovery codes
    $oldCodes = $user->fresh()->two_factor_recovery_codes;
    $component->set('twoFactorPasswordConfirm', 'secret1234')
        ->call('regenerateRecoveryCodes')
        ->assertHasNoErrors()
        ->assertSet('showRecoveryCodesModal', true);
    expect($user->fresh()->two_factor_recovery_codes)->not->toBe($oldCodes);

    // 4. Logout & test TOTP login challenge (must NOT send email OTP)
    $this->post('/logout');
    $this->post('/login', [
        'email' => 'totp@familyhub.test',
        'password' => 'secret1234',
    ])->assertRedirect(route('two-factor.challenge'));

    Notification::assertNothingSent();

    $this->post(route('two-factor.login'), [
        'code' => $google2fa->getCurrentOtp($secret),
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);

    // 5. Logout other sessions removes foreign session rows
    DB::table('sessions')->insert([
        'id' => 'foreign-session-id-123',
        'user_id' => $user->id,
        'ip_address' => '10.0.0.5',
        'user_agent' => 'Mozilla/5.0 (Android 14) Chrome/120.0',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => time(),
    ]);

    app(HouseholdContext::class)->use($household);
    Livewire::test(ProfileSettings::class)
        ->set('sessionsPasswordConfirm', 'secret1234')
        ->call('logoutOtherSessions')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', 'foreign-session-id-123')->exists())->toBeFalse();
});

it('supports quiet hours toggle, notification center open/filter/clear, and admin soft-deleted household restore', function (): void {
    Mail::fake();

    $owner = User::create([
        'name' => 'Owner Core',
        'email' => 'ownercore@familyhub.test',
        'password' => 'password123',
        'quiet_hours_start' => '21:00:00',
        'quiet_hours_end' => '06:00:00',
    ]);
    $household = app(CreateHousehold::class)->handle($owner, 'Keluarga Core', 1, 'Asia/Jakarta');
    $household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($owner);
    app(HouseholdContext::class)->use($household);

    // Quiet hours toggle off clears start/end
    Livewire::test(NotificationSettings::class)
        ->set('quiet_hours_enabled', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($owner->fresh()->quiet_hours_start)->toBeNull()
        ->and($owner->fresh()->quiet_hours_end)->toBeNull();

    // Notification center filter + clear read
    $owner->notifications()->create([
        'id' => (string) \Illuminate\Support\Str::uuid(),
        'type' => 'App\\Core\\Notifications\\TestNotification',
        'data' => ['title' => 'Notif Baca', 'url' => '/settings/profile'],
        'read_at' => now(),
    ]);
    $unread = $owner->notifications()->create([
        'id' => (string) \Illuminate\Support\Str::uuid(),
        'type' => 'App\\Core\\Notifications\\TestNotification',
        'data' => ['title' => 'Notif Baru', 'url' => '/settings/profile'],
        'read_at' => null,
    ]);

    Livewire::test(NotificationCenter::class)
        ->call('setFilter', 'unread')
        ->assertSee('Notif Baru')
        ->assertDontSee('Notif Baca')
        ->call('openNotification', $unread->id)
        ->assertRedirect('/settings/profile');

    expect($unread->fresh()->read_at)->not->toBeNull();

    Livewire::test(NotificationCenter::class)
        ->call('clearRead')
        ->assertHasNoErrors();

    expect($owner->notifications()->count())->toBe(0);

    // Household group_digest_time + soft delete
    Livewire::test(HouseholdSettings::class)
        ->set('group_digest_time', '06:30')
        ->call('updateHousehold')
        ->assertHasNoErrors();

    expect($household->fresh()->group_digest_time)->toBe('06:30:00');

    Livewire::test(HouseholdSettings::class)
        ->set('delete_confirm_name', 'Keluarga Core')
        ->set('delete_confirm_password', 'password123')
        ->call('softDeleteHousehold')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect(Household::withTrashed()->find($household->id)?->trashed())->toBeTrue();

    // System Admin restores soft-deleted household + sends test email
    $admin = User::create([
        'name' => 'Sys Admin',
        'email' => 'sysadmin@familyhub.test',
        'password' => 'adminpass123',
    ]);
    $admin->is_system_admin = true;
    $admin->save();

    $this->actingAs($admin);
    Livewire::test(AdminDashboard::class)
        ->call('setHouseholdTab', 'trashed')
        ->assertSee('Keluarga Core')
        ->call('restoreHousehold', $household->id)
        ->assertHasNoErrors()
        ->call('sendTestEmail')
        ->assertHasNoErrors();

    expect(Household::find($household->id))->not->toBeNull();
});
