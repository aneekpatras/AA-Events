<?php

namespace App\Support;

/** Extracts the 11-character video ID from the YouTube links people actually paste. */
class YouTube
{
    public const ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    /** Canonical watch URL for a pasted value, or null if no valid ID. This is what gets saved. */
    public static function canonicalUrl(?string $input): ?string
    {
        $id = self::extractId($input);

        return $id ? 'https://www.youtube.com/watch?v='.$id : null;
    }

    /**
     * Accepts: a full <iframe> embed code, youtu.be/ID, youtube.com/watch?v=ID, /shorts/ID, /embed/ID, /live/ID, /v/ID,
     * youtube-nocookie.com/embed/ID, m.youtube.com and music.youtube.com (any extra ?params are ignored).
     * A bare 11-character ID is accepted too. Anything else returns null.
     */
    public static function extractId(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        // Pasted embed code (YouTube > Share > Embed): take only the src URL. The HTML itself is never kept.
        if (stripos($input, '<iframe') !== false) {
            if (! preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/is', $input, $src)) {
                return null;
            }
            $input = html_entity_decode(trim($src[2]), ENT_QUOTES | ENT_HTML5);
            if (str_starts_with($input, '//')) {
                $input = 'https:'.$input;
            }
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
