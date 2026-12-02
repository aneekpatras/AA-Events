<?php

namespace App\Support;

/** Extracts the 11-character video ID from the YouTube links people actually paste. */
class YouTube
{
    public const ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    /**
     * Accepts: youtu.be/ID, youtube.com/watch?v=ID, /shorts/ID, /embed/ID, /live/ID, /v/ID,
     * youtube-nocookie.com/embed/ID, m.youtube.com and music.youtube.com (any extra ?params are ignored).
     * A bare 11-character ID is accepted too. Anything else returns null.
     */
    public static function extractId(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        if (preg_match(self::ID_PATTERN, $input)) {
            return $input;
        }

        if (! preg_match('#^(?:https?://)?([^/?\#]+)(/[^?\#]*)?(?:\?([^\#]*))?#i', $input, $m)) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./i', '', $m[1]));
        $path = $m[2] ?? '';
        parse_str($m[3] ?? '', $query);

        $id = null;

        if ($host === 'youtu.be') {
            $id = trim(explode('/', ltrim($path, '/'))[0] ?? '');
        } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            if (preg_match('#^/(?:shorts|embed|live|v)/([^/?\#]+)#i', $path, $p)) {
                $id = $p[1];
            } elseif (preg_match('#^/watch/?$#i', $path)) {
                $id = $query['v'] ?? null;
            }
        }

        return (is_string($id) && preg_match(self::ID_PATTERN, $id)) ? $id : null;
    }
}
