<?php

namespace App\Support;

final class SafeUrl
{
    /**
     * Only explicit http(s) links are safe to render as clickable href values.
     * This also guards legacy rows saved before URL validation was tightened.
     */
    public static function isHttp(?string $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $url = trim($url);
        if ($url === '') {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true);
    }
}
