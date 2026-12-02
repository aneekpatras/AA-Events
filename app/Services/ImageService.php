<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Turns any uploaded photo (JPG, PNG, WebP...) into a web-friendly WebP plus a small thumbnail.
 * Files live on the "public" disk, so they are served from /storage/... (run `php artisan storage:link` once).
 */
class ImageService
{
    public const FULL_WIDTH = 1800;   // largest side of the big picture (lightbox)
    public const THUMB_WIDTH = 600;   // grid thumbnail
    public const QUALITY = 82;

    /**
     * @param  string  $storedPath  path of the uploaded file on the public disk (e.g. gallery/incoming/abc.jpg)
     * @return array{path: string, thumb_path: string, width: int, height: int}
     */
    public function convert(string $storedPath, string $directory = 'gallery', string $disk = 'public'): array
    {
        $storage = Storage::disk($disk);
        $name = Str::lower(Str::random(20));

        $image = Image::read($storage->path($storedPath))->scaleDown(width: self::FULL_WIDTH, height: self::FULL_WIDTH);
        $storage->put("{$directory}/{$name}.webp", (string) $image->toWebp(self::QUALITY), 'public');

        $thumb = Image::read($storage->path($storedPath))->scaleDown(width: self::THUMB_WIDTH, height: self::THUMB_WIDTH);
        $storage->put("{$directory}/thumbs/{$name}.webp", (string) $thumb->toWebp(78), 'public');

        $storage->delete($storedPath); // the original upload is no longer needed

        return [
            'path' => "{$directory}/{$name}.webp",
            'thumb_path' => "{$directory}/thumbs/{$name}.webp",
            'width' => $image->width(),
            'height' => $image->height(),
        ];
    }
}
