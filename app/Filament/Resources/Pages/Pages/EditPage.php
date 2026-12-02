<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Services\ImageService;
use App\Support\AboutDefaults;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public function getTitle(): string
    {
        return 'Edit: '.$this->record->title;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /** First time the About page is opened for editing: show the current text so nothing is lost. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['slug'] ?? null) === 'about') {
            $data['extras'] = ($data['extras'] ?? []) + ['why' => AboutDefaults::why(), 'steps' => AboutDefaults::steps()];
        }

        return $data;
    }

    /** About page pictures: convert new uploads to WebP, keep sizes, delete replaced or removed files. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->slug !== 'about') {
            return $data;
        }

        $old = $this->record->extras ?? [];
        $new = $data['extras'] ?? [];
        $images = app(ImageService::class);
        $disk = Storage::disk('public');

        foreach (['image', 'image2'] as $key) {
            $path = $new[$key] ?? null;
            $path = is_array($path) ? (reset($path) ?: null) : $path;
            $oldPath = $old[$key] ?? null;

            if ($path && str_starts_with($path, 'about/incoming/')) {
                $converted = $images->convert($path, 'about'); // WebP, max 1800 px, original removed
                $path = $converted['path'];
                $new[$key.'_w'] = $converted['width'];
                $new[$key.'_h'] = $converted['height'];
            } elseif ($path && $path === $oldPath) {
                $new[$key.'_w'] = $old[$key.'_w'] ?? null;
                $new[$key.'_h'] = $old[$key.'_h'] ?? null;
            } else {
                unset($new[$key.'_w'], $new[$key.'_h']);
            }

            if ($oldPath && $oldPath !== $path) {
                $disk->delete([$oldPath, preg_replace('#/([^/]+)$#', '/thumbs/$1', $oldPath)]);
            }

            $new[$key] = $path;
        }

        $data['extras'] = $new;

        return $data;
    }
}