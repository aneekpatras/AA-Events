<?php

namespace App\Support;

/**
 * Absolute URLs for search engines (canonical links, sitemap, structured data, social images).
 * They always use APP_URL (your real domain), no matter which address the visitor typed.
 */
class Seo
{
    public static function absolute(string $path = ''): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $path = ltrim($path, '/');

        return $path === '' ? $base.'/' : $base.'/'.$path;
    }

    /** Current page URL on the real domain, without any ?query string. */
    public static function current(): string
    {
        return self::absolute(request()->path() === '/' ? '' : request()->path());
    }
}