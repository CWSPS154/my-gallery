<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Support;

class YouTube
{
    private const HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com'];

    private const ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    public static function videoId(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || ! isset($parts['host'])) {
            return null;
        }

        // Only real web links: rejects javascript:, data:, ftp: and scheme-relative URLs.
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $segments = array_values(array_filter(explode('/', $parts['path'] ?? '')));

        if ($host === 'youtu.be') {
            $candidate = $segments[0] ?? null;
        } elseif (in_array($host, self::HOSTS, true)) {
            if (in_array($segments[0] ?? null, ['shorts', 'embed'], true)) {
                $candidate = $segments[1] ?? null;
            } elseif (($segments[0] ?? null) === 'watch') {
                parse_str($parts['query'] ?? '', $params);
                $candidate = is_string($params['v'] ?? null) ? $params['v'] : null;
            } else {
                $candidate = null;
            }
        } else {
            return null;
        }

        return is_string($candidate) && preg_match(self::ID_PATTERN, $candidate) ? $candidate : null;
    }

    public static function embedUrl(string $url): ?string
    {
        $id = self::videoId($url);

        return $id ? 'https://www.youtube-nocookie.com/embed/'.$id : null;
    }

    /**
     * A clean watch link rebuilt from the video id (never the stored URL as entered).
     */
    public static function watchUrl(string $url): ?string
    {
        $id = self::videoId($url);

        return $id ? 'https://www.youtube.com/watch?v='.$id : null;
    }

    public static function thumbnailUrl(string $url): ?string
    {
        $id = self::videoId($url);

        return $id ? 'https://img.youtube.com/vi/'.$id.'/maxresdefault.jpg' : null;
    }

    public static function isValid(string $url): bool
    {
        return self::videoId($url) !== null;
    }
}
