<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

class GeoIpResolver
{
    /**
     * Resolve country, country_code, and city from CDN/proxy headers or IP lookup.
     *
     * @return array{country: string, country_code: ?string, city: string, ip: string}
     */
    public static function resolve(IncomingRequest $request): array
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

        if ($headerCountry !== null || ($headerCountryCode !== null && strtoupper($headerCountryCode) !== 'XX' && strtoupper($headerCountryCode) !== 'T1')) {
            $code    = $headerCountryCode ? strtoupper(mb_substr($headerCountryCode, 0, 10)) : null;
            $country = $headerCountry ?: self::countryNameFromCode($code);
            $city    = $headerCity ? rawurldecode($headerCity) : 'Unknown';

            return [
                'country'      => mb_substr($country, 0, 100),
                'country_code' => $code,
                'city'         => mb_substr($city !== '' ? $city : 'Unknown', 0, 120),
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

        // 3. Skip external lookup in testing environment
        if (ENVIRONMENT === 'testing') {
            return [
                'country'      => 'Unknown',
                'country_code' => null,
                'city'         => 'Unknown',
                'ip'           => $ip,
            ];
        }

        // 4. Cached IP geolocation lookup (24h TTL)
        $cacheKey = 'geoip_' . md5($ip);
        try {
            $cache  = cache();
            $cached = $cache->get($cacheKey);
            if (is_array($cached) && isset($cached['country'])) {
                return [
                    'country'      => $cached['country'],
                    'country_code' => $cached['country_code'] ?? null,
                    'city'         => $cached['city'] ?? 'Unknown',
                    'ip'           => $ip,
                ];
            }
        } catch (\Throwable) {
            $cache = null;
        }

        $lookup = self::lookupExternal($ip);

        if ($cache !== null && $lookup['country'] !== 'Unknown') {
            try {
                $cache->save($cacheKey, $lookup, 86400);
            } catch (\Throwable) {
                // Ignore cache write errors
            }
        }

        return [
            'country'      => $lookup['country'],
            'country_code' => $lookup['country_code'],
            'city'         => $lookup['city'],
            'ip'           => $ip,
        ];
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

        $raw = @file_get_contents('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,city', false, $context);
        if (! is_string($raw) || $raw === '') {
            return $default;
        }

        $json = json_decode($raw, true);
        if (! is_array($json) || ($json['status'] ?? '') !== 'success') {
            return $default;
        }

        return [
            'country'      => mb_substr((string) ($json['country'] ?: 'Unknown'), 0, 100),
            'country_code' => ! empty($json['countryCode']) ? strtoupper(mb_substr((string) $json['countryCode'], 0, 10)) : null,
            'city'         => mb_substr((string) ($json['city'] ?: 'Unknown'), 0, 120),
        ];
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
