<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

final class NoteLinkInspector
{
    /**
     * @return array{url: string, kind: string, title: string|null, latitude: float|null, longitude: float|null}
     */
    public function inspect(string $rawUrl, bool $fetchTitle = false): array
    {
        $url = trim($rawUrl);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('URL tidak valid.');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Hanya tautan http:// atau https:// yang didukung.');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        $kind = $this->detectKind($host, $path);
        [$latitude, $longitude] = $kind === 'google_maps'
            ? $this->extractCoordinates($url)
            : [null, null];

        $title = null;
        if ($fetchTitle && $scheme === 'https') {
            $title = $this->fetchPageTitle($url, $host);
        }

        return [
            'url' => $url,
            'kind' => $kind,
            'title' => $title,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    /**
     * @return list<string>
     */
    public function extractUrls(string $text): array
    {
        if ($text === '') {
            return [];
        }

        preg_match_all('~https?://[^\s<>"]+~i', $text, $matches);
        $urls = [];
        foreach ($matches[0] as $raw) {
            $cleaned = rtrim($raw, '.,;:)!?]\'"');
            if (filter_var($cleaned, FILTER_VALIDATE_URL) !== false) {
                $urls[] = $cleaned;
            }
        }

        return array_values(array_unique($urls));
    }

    private function detectKind(string $host, string $path): string
    {
        $normalizedHost = (string) preg_replace('/^www\./i', '', $host);

        if (
            str_starts_with($normalizedHost, 'maps.google.')
            || $normalizedHost === 'maps.app.goo.gl'
            || ($normalizedHost === 'goo.gl' && str_starts_with($path, '/maps'))
            || (str_starts_with($normalizedHost, 'google.') && str_starts_with($path, '/maps'))
        ) {
            return 'google_maps';
        }

        if (str_contains($normalizedHost, 'youtube.com') || $normalizedHost === 'youtu.be') {
            return 'youtube';
        }

        if (str_contains($normalizedHost, 'instagram.com')) {
            return 'instagram';
        }

        if (str_contains($normalizedHost, 'tiktok.com')) {
            return 'tiktok';
        }

        foreach (['tokopedia.com', 'shopee.co.id', 'blibli.com', 'lazada.co.id'] as $shop) {
            if ($normalizedHost === $shop || str_ends_with($normalizedHost, '.' . $shop)) {
                return 'marketplace';
            }
        }

        if (in_array($normalizedHost, ['wa.me', 'chat.whatsapp.com', 'api.whatsapp.com'], true)) {
            return 'whatsapp';
        }

        return 'web';
    }

    /**
     * @return array{0: float|null, 1: float|null}
     */
    private function extractCoordinates(string $url): array
    {
        if (preg_match('/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/', $url, $m) === 1) {
            return $this->validateCoords((float) $m[1], (float) $m[2]);
        }

        if (preg_match('/[?&](?:q|ll|query|center)=(-?\d{1,3}\.\d+)(?:%2C|,)(-?\d{1,3}\.\d+)/i', $url, $m) === 1) {
            return $this->validateCoords((float) $m[1], (float) $m[2]);
        }

        if (preg_match('/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/', $url, $m) === 1) {
            return $this->validateCoords((float) $m[1], (float) $m[2]);
        }

        return [null, null];
    }

    /**
     * @return array{0: float|null, 1: float|null}
     */
    private function validateCoords(float $lat, float $lng): array
    {
        if ($lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0) {
            return [round($lat, 7), round($lng, 7)];
        }

        return [null, null];
    }

    private function fetchPageTitle(string $url, string $host): ?string
    {
        if ($host === '' || ! $this->isPublicHost($host)) {
            return null;
        }

        try {
            $response = Http::timeout(3)
                ->connectTimeout(2)
                ->withoutRedirecting()
                ->withHeaders(['User-Agent' => 'FamilyHubVault/1.0'])
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
                return null;
            }

            $body = substr($response->body(), 0, 65536);

            if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $m) === 1
                || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:title["\']/i', $body, $m) === 1) {
                return $this->cleanTitle($m[1]);
            }

            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m) === 1) {
                return $this->cleanTitle($m[1]);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function isPublicHost(string $host): bool
    {
        if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $ips = gethostbynamel($host);
        if (! is_array($ips) || $ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    private function cleanTitle(string $raw): ?string
    {
        $decoded = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collapsed = trim((string) preg_replace('/\s+/u', ' ', $decoded));

        if ($collapsed === '') {
            return null;
        }

        return Str::limit($collapsed, 180, '…');
    }
}
