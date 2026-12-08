<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

class GeoIpResolver
{
    /**
     * Resolve country, country_code, and city from CDN/proxy headers or IP lookup.
     *
     * @param callable(string): array{country: string, country_code: ?string, city: string}|null $externalLookup
     *
     * @return array{country: string, country_code: ?string, city: string, ip: string}
     */
    public static function resolve(IncomingRequest $request, ?callable $externalLookup = null): array
    {
        $ip = self::extractClientIp($request);

        // 1. Prefer CDN / reverse-proxy geo headers (Cloudflare, Vercel, CloudFront, Nginx GeoIP)
        $headerCountryCode = self::firstHeader($request, [
            'CF-IPCountry',
            'X-Vercel-IP-Country',
            'CloudFront-Viewer-Country',
            'X-GeoIP-Country-Code',
        ]);
        $headerCountry = self::firstHeader($request, [
            'X-GeoIP-Country',
            'CloudFront-Viewer-Country-Name',
        ]);
        $headerCity = self::firstHeader($request, [
            'CF-IPCity',
            'X-Vercel-IP-City',
            'CloudFront-Viewer-City',
            'X-GeoIP-City',
        ]);

        $hasHeaderCountry = $headerCountry !== null
            || ($headerCountryCode !== null && strtoupper($headerCountryCode) !== 'XX' && strtoupper($headerCountryCode) !== 'T1');
        $cityFromHeader = $headerCity !== null ? trim(rawurldecode($headerCity)) : '';

        if ($hasHeaderCountry) {
            $code    = $headerCountryCode ? strtoupper(mb_substr($headerCountryCode, 0, 10)) : null;
            $country = $headerCountry ?: self::countryNameFromCode($code);
            $city    = $cityFromHeader !== '' ? $cityFromHeader : 'Unknown';

            // When proxy provides country (e.g. Cloudflare CF-IPCountry) without city header,
            // fall back to cached/external IP lookup to resolve the city.
            if ($city === 'Unknown' && $ip !== '' && self::isPublicIp($ip)) {
                $lookup = self::resolveByIp($ip, $externalLookup);
                if ($lookup['city'] !== 'Unknown') {
                    $city = $lookup['city'];
                }
            }

            return [
                'country'      => mb_substr($country, 0, 100),
                'country_code' => $code,
                'city'         => mb_substr($city, 0, 120),
                'ip'           => $ip,
            ];
        }

        // 2. Private / localhost IPs
        if ($ip === '' || ! self::isPublicIp($ip)) {
            return [
                'country'      => 'Local',
                'country_code' => null,
                'city'         => 'Localhost',
                'ip'           => $ip,
            ];
        }

        // 3. Cached or external IP geolocation lookup
        $lookup = self::resolveByIp($ip, $externalLookup);

        return [
            'country'      => $lookup['country'],
            'country_code' => $lookup['country_code'],
            'city'         => $lookup['city'],
            'ip'           => $ip,
        ];
    }

    /**
     * Resolve geolocation for a public IP using 24h cache and external lookup.
     *
     * @param callable(string): array{country: string, country_code: ?string, city: string}|null $externalLookup
     *
     * @return array{country: string, country_code: ?string, city: string}
     */
    private static function resolveByIp(string $ip, ?callable $externalLookup = null): array
    {
        if ($externalLookup === null && ENVIRONMENT === 'testing') {
            return [
                'country'      => 'Unknown',
                'country_code' => null,
                'city'         => 'Unknown',
            ];
        }

        $cacheKey = 'geoip_' . md5($ip);
        $cache    = null;
        if ($externalLookup === null) {
            try {
                $cache  = cache();
                $cached = $cache->get($cacheKey);
                if (is_array($cached) && isset($cached['country'])) {
                    return [
                        'country'      => $cached['country'],
                        'country_code' => $cached['country_code'] ?? null,
                        'city'         => $cached['city'] ?? 'Unknown',
                    ];
                }
            } catch (\Throwable) {
                $cache = null;
            }
        }

        $lookup = $externalLookup !== null
            ? $externalLookup($ip)
            : self::lookupExternal($ip);

        if ($cache !== null && $lookup['country'] !== 'Unknown') {
            try {
                $cache->save($cacheKey, $lookup, 86400);
            } catch (\Throwable) {
                // Ignore cache write errors
            }
        }

        return $lookup;
    }

    public static function extractClientIp(IncomingRequest $request): string
    {
        $cfIp = trim($request->getHeaderLine('CF-Connecting-IP'));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        $forwarded = trim($request->getHeaderLine('X-Forwarded-For'));
        if ($forwarded !== '') {
            $first = trim(explode(',', $forwarded)[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }

        $realIp = trim($request->getHeaderLine('X-Real-IP'));
        if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP)) {
            return $realIp;
        }

        return (string) $request->getIPAddress();
    }

    public static function hashIp(string $ip): ?string
    {
        if ($ip === '') {
            return null;
        }

        $salt = (string) (env('encryption.key') ?: 'blog-analytics-salt');

        return hash('sha256', $ip . '|' . $salt);
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private static function firstHeader(IncomingRequest $request, array $names): ?string
    {
        foreach ($names as $name) {
            $val = trim($request->getHeaderLine($name));
            if ($val !== '') {
                return $val;
            }
        }

        return null;
    }

    /**
     * @return array{country: string, country_code: ?string, city: string}
     */
    private static function lookupExternal(string $ip): array
    {
        $default = [
            'country'      => 'Unknown',
            'country_code' => null,
            'city'         => 'Unknown',
        ];

        $context = stream_context_create([
            'http' => [
                'timeout'       => 1.5,
                'ignore_errors' => true,
                'header'        => "Accept: application/json\r\n",
            ],
        ]);

        $encodedIp = rawurlencode($ip);

        // Primary provider: ip-api.com
        $raw  = @file_get_contents('http://ip-api.com/json/' . $encodedIp . '?fields=status,country,countryCode,city', false, $context);
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($json) && ($json['status'] ?? '') === 'success') {
            $result = [
                'country'      => mb_substr((string) (($json['country'] ?? '') ?: 'Unknown'), 0, 100),
                'country_code' => ! empty($json['countryCode']) ? strtoupper(mb_substr((string) $json['countryCode'], 0, 10)) : null,
                'city'         => mb_substr((string) (($json['city'] ?? '') ?: 'Unknown'), 0, 120),
            ];
            if ($result['city'] !== 'Unknown') {
                return $result;
            }
        }

        // Fallback provider: ipwho.is (HTTPS, no API key required)
        $fallbackRaw  = @file_get_contents('https://ipwho.is/' . $encodedIp, false, $context);
        $fallbackJson = is_string($fallbackRaw) && $fallbackRaw !== '' ? json_decode($fallbackRaw, true) : null;
        if (is_array($fallbackJson) && ($fallbackJson['success'] ?? false) === true) {
            return [
                'country'      => mb_substr((string) (($fallbackJson['country'] ?? '') ?: ($result['country'] ?? 'Unknown')), 0, 100),
                'country_code' => ! empty($fallbackJson['country_code']) ? strtoupper(mb_substr((string) $fallbackJson['country_code'], 0, 10)) : ($result['country_code'] ?? null),
                'city'         => mb_substr((string) (($fallbackJson['city'] ?? '') ?: 'Unknown'), 0, 120),
            ];
        }

        return $result ?? $default;
    }

    private static function countryNameFromCode(?string $code): string
    {
        if ($code === null || $code === '') {
            return 'Unknown';
        }

        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-' . $code, 'en');
            if (is_string($name) && $name !== '' && strtoupper($name) !== strtoupper($code)) {
                return $name;
            }
        }

        $common = [
            'BR' => 'Brazil',
            'US' => 'United States',
            'ES' => 'Spain',
            'PT' => 'Portugal',
            'AR' => 'Argentina',
            'MX' => 'Mexico',
            'CO' => 'Colombia',
            'CL' => 'Chile',
            'PE' => 'Peru',
            'VE' => 'Venezuela',
            'UY' => 'Uruguay',
            'DE' => 'Germany',
            'FR' => 'France',
            'GB' => 'United Kingdom',
            'CA' => 'Canada',
            'IT' => 'Italy',
        ];

        return $common[$code] ?? $code;
    }
}
