<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Services\ImageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryVideo extends Model
{
    use HasSortOrder;

    public const INCOMING = 'gallery/videos/incoming';

    protected $fillable = ['path', 'poster_path', 'alt_text', 'event_type', 'sort_order', 'is_active'];

    protected static function booted(): void
    {
        // A freshly uploaded poster (any JPG/PNG/WebP) is resized and saved as WebP.
        static::saving(function (self $v) {
            if ($v->poster_path && str_starts_with($v->poster_path, self::INCOMING.'/')) {
                $v->poster_path = app(ImageService::class)->poster($v->poster_path);
            }
        });

        // Replacing a file removes the old one.
        static::updated(function (self $v) {
            foreach (['path', 'poster_path'] as $col) {
                $old = $v->getOriginal($col);
                if ($old && $old !== $v->{$col}) {
                    Storage::disk('public')->delete($old);
                }
            }
        });

        // Deleting a video also deletes its files.
        static::deleting(function (self $v) {
            Storage::disk('public')->delete(array_filter([$v->path, $v->poster_path]));
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
