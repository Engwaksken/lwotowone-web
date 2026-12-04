<?php

namespace App\Services;

/** Turns a YouTube or Vimeo page link into a privacy-friendly embed URL. Other links return null. */
class VideoEmbed
{
    public static function url(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('~^https?://~i', $url)) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        $videoId = null;

        if ($host === 'youtu.be') {
            $videoId = trim($path, '/');
        } elseif ($host === 'youtube.com' || str_ends_with($host, '.youtube.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $videoId = $query['v'] ?? (preg_match('~/(?:embed|shorts|live)/([A-Za-z0-9_-]{6,})~', $path, $match) ? $match[1] : null);
        }
        if (is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
            return 'https://www.youtube-nocookie.com/embed/'.$videoId.'?rel=0';
        }
        if (($host === 'vimeo.com' || str_ends_with($host, '.vimeo.com')) && preg_match('~/(?:video/)?([0-9]{5,})~', $path, $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }
}
