<?php

namespace App\Libraries;

class VisitParser
{
    /**
     * Parse a User-Agent string into browser, OS, device type, and bot flag.
     *
     * @return array{browser: string, os: string, device_type: string, is_bot: bool}
     */
    public static function parseUserAgent(string $userAgent): array
    {
        $ua = trim($userAgent);
        if ($ua === '') {
            return [
                'browser'     => 'Unknown',
                'os'          => 'Unknown',
                'device_type' => 'desktop',
                'is_bot'      => false,
            ];
        }

        $isBot = (bool) preg_match(
            '/(bot|crawler|spider|slurp|mediapartners|facebookexternalhit|bingpreview|whatsapp|telegrambot|twitterbot|linkedinbot|headlesschrome|lighthouse|curl|wget|python-requests|postman)/i',
            $ua
        );

        $browser = self::detectBrowser($ua);
        $os      = self::detectOs($ua);
        $device  = self::detectDevice($ua, $isBot);

        return [
            'browser'     => $browser,
            'os'          => $os,
            'device_type' => $device,
            'is_bot'      => $isBot,
        ];
    }

    private static function detectBrowser(string $ua): string
    {
        $patterns = [
            'Edge'             => '/Edg(?:A|iOS)?\/[\d.]+/i',
            'Opera'            => '/(?:OPR|Opera)\/[\d.]+/i',
            'Samsung Internet' => '/SamsungBrowser\/[\d.]+/i',
            'Brave'            => '/Brave\/[\d.]+/i',
            'Vivaldi'          => '/Vivaldi\/[\d.]+/i',
            'Firefox'          => '/(?:Firefox|FxiOS)\/[\d.]+/i',
            'Chrome'           => '/(?:Chrome|CriOS)\/[\d.]+/i',
            'Safari'           => '/Safari\/[\d.]+/i',
            'Internet Explorer'=> '/(?:MSIE |Trident\/)/i',
        ];

        foreach ($patterns as $name => $regex) {
            if (preg_match($regex, $ua)) {
                return $name;
            }
        }

        return 'Other';
    }

    private static function detectOs(string $ua): string
    {
        if (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            return 'iOS';
        }
        if (preg_match('/Android/i', $ua)) {
            return 'Android';
        }
        if (preg_match('/Windows/i', $ua)) {
            return 'Windows';
        }
        if (preg_match('/Macintosh|Mac OS X/i', $ua)) {
            return 'macOS';
        }
        if (preg_match('/CrOS/i', $ua)) {
            return 'ChromeOS';
        }
        if (preg_match('/Linux/i', $ua)) {
            return 'Linux';
        }

        return 'Other';
    }

    private static function detectDevice(string $ua, bool $isBot): string
    {
        if ($isBot) {
            return 'bot';
        }
        if (preg_match('/iPad|Tablet|PlayBook|Silk|(?:Android(?!.*Mobile))/i', $ua)) {
            return 'tablet';
        }
        if (preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * Normalize traffic source from UTM source and/or HTTP referrer.
     *
     * @return array{source: string, url: ?string, utm_source: ?string}
     */
    public static function parseReferrer(?string $referrer, ?string $utmSource = null, ?string $ownHost = null): array
    {
        $cleanUtm = $utmSource !== null ? trim($utmSource) : '';
        $cleanRef = $referrer !== null ? trim($referrer) : '';

        $normalizedUrl = null;
        if ($cleanRef !== '' && filter_var($cleanRef, FILTER_VALIDATE_URL)) {
            $normalizedUrl = mb_substr($cleanRef, 0, 500);
        }

        if ($cleanUtm !== '') {
            return [
                'source'     => self::normalizeKnownSource($cleanUtm),
                'url'        => $normalizedUrl,
                'utm_source' => mb_substr($cleanUtm, 0, 100),
            ];
        }

        if ($normalizedUrl === null) {
            return [
                'source'     => 'Direct',
                'url'        => null,
                'utm_source' => null,
            ];
        }

        $refHost = strtolower((string) parse_url($normalizedUrl, PHP_URL_HOST));
        $refHost = preg_replace('/^www\./', '', $refHost) ?? $refHost;

        $cleanOwnHost = $ownHost !== null ? strtolower(preg_replace('/^www\./', '', $ownHost) ?? $ownHost) : '';
        if ($refHost === '' || ($cleanOwnHost !== '' && $refHost === $cleanOwnHost)) {
            return [
                'source'     => 'Direct',
                'url'        => null,
                'utm_source' => null,
            ];
        }

        return [
            'source'     => self::mapHostToSource($refHost),
            'url'        => $normalizedUrl,
            'utm_source' => null,
        ];
    }

    private static function normalizeKnownSource(string $raw): string
    {
        $lower = strtolower($raw);
        $map   = [
            'google'     => 'Google',
            'bing'       => 'Bing',
            'duckduckgo' => 'DuckDuckGo',
            'yahoo'      => 'Yahoo',
            'linkedin'   => 'LinkedIn',
            'github'     => 'GitHub',
            'twitter'    => 'X (Twitter)',
            'x'          => 'X (Twitter)',
            'facebook'   => 'Facebook',
            'fb'         => 'Facebook',
            'instagram'  => 'Instagram',
            'ig'         => 'Instagram',
            'youtube'    => 'YouTube',
            'whatsapp'   => 'WhatsApp',
            'telegram'   => 'Telegram',
            'reddit'     => 'Reddit',
            'newsletter' => 'Newsletter',
            'email'      => 'Email',
        ];

        if (isset($map[$lower])) {
            return $map[$lower];
        }

        return mb_substr(ucfirst($lower), 0, 120);
    }

    private static function mapHostToSource(string $host): string
    {
        $rules = [
            'Google'      => '/(^|\.)google\./i',
            'Bing'        => '/(^|\.)bing\.com$/i',
            'DuckDuckGo'  => '/(^|\.)duckduckgo\.com$/i',
            'Yahoo'       => '/(^|\.)yahoo\./i',
            'LinkedIn'    => '/(^|\.)(linkedin\.com|lnkd\.in)$/i',
            'GitHub'      => '/(^|\.)github\.com$/i',
            'X (Twitter)' => '/(^|\.)(twitter\.com|x\.com|t\.co)$/i',
            'Facebook'    => '/(^|\.)(facebook\.com|fb\.com|fb\.me)$/i',
            'Instagram'   => '/(^|\.)instagram\.com$/i',
            'YouTube'     => '/(^|\.)(youtube\.com|youtu\.be)$/i',
            'WhatsApp'    => '/(^|\.)(whatsapp\.com|wa\.me)$/i',
            'Telegram'    => '/(^|\.)(t\.me|telegram\.org)$/i',
            'Reddit'      => '/(^|\.)reddit\.com$/i',
        ];

        foreach ($rules as $label => $regex) {
            if (preg_match($regex, $host)) {
                return $label;
            }
        }

        return mb_substr($host, 0, 120);
    }
}
