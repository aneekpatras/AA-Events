<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasSortOrder;

    protected $fillable = ['path', 'thumb_path', 'width', 'height', 'alt_text', 'event_type', 'sort_order', 'is_active'];

    protected static function booted(): void
    {
        // Deleting a photo also deletes its files from the server.
        static::deleting(function (self $g) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete(array_filter([$g->path, $g->thumb_path]));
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
