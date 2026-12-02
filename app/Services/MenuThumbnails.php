<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

/**
 * Small WebP copies of drink photos (192px and 384px wide) so the 96px menu thumbnails do not download the full image.
 * Stored next to the original: menu/abc.jpg -> menu/thumbs/abc-192.webp and menu/thumbs/abc-384.webp.
 */
class MenuThumbnails
{
    public const SIZES = [192, 384];

    public static function path(string $image, int $size): string
    {
        $dir = trim(dirname($image), '.\/');

        return ($dir === '' ? '' : $dir.'/').'thumbs/'.pathinfo($image, PATHINFO_FILENAME)."-{$size}.webp";
    }

    /** Creates both sizes. Returns false (and leaves the original in use) if the image cannot be read. */
    public function generate(?string $image, string $disk = 'public'): bool
    {
        $storage = Storage::disk($disk);
        if (! $image || ! $storage->exists($image)) {
            return false;
        }
        try {
            foreach (self::SIZES as $size) {
                $thumb = Image::read($storage->path($image))->cover($size, $size); // square, matches the 96x96 crop
                $storage->put(self::path($image, $size), (string) $thumb->toWebp(80), 'public');
            }

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public function delete(?string $image, string $disk = 'public'): void
    {
        if (! $image) {
            return;
        }
        foreach (self::SIZES as $size) {
            Storage::disk($disk)->delete(self::path($image, $size));
        }
    }

    /** @return array{src: string, srcset: string}|null  null when a thumbnail is missing (callers fall back to the original) */
    public function urls(?string $image, string $disk = 'public'): ?array
    {
        if (! $image) {
            return null;
        }
        $storage = Storage::disk($disk);
        $parts = [];
        foreach (self::SIZES as $size) {
            if (! $storage->exists(self::path($image, $size))) {
                return null;
            }
            $parts[$size] = asset('storage/'.self::path($image, $size));
        }

        return ['src' => $parts[192], 'srcset' => "{$parts[192]} 192w, {$parts[384]} 384w"];
    }
}
