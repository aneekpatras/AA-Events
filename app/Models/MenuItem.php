<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    use HasSortOrder;

    protected $fillable = ['menu_category_id', 'name', 'description', 'price', 'image', 'is_active', 'sort_order'];

    protected static function booted(): void
    {
        // New or replaced photo: make the small WebP copies (and tidy the old ones up).
        static::saved(function (self $item) {
            if ($item->wasChanged('image') || ($item->wasRecentlyCreated && $item->image)) {
                $thumbs = app(\App\Services\MenuThumbnails::class);
                if ($item->wasChanged('image') && ($old = $item->getOriginal('image'))) {
                    $thumbs->delete($old);
                }
                $thumbs->generate($item->image);
            }
        });
        static::deleted(fn (self $item) => app(\App\Services\MenuThumbnails::class)->delete($item->image));
    }

    /** Small WebP copies for the 96px menu picture, or null if they are missing (then the original is used). */
    public function thumbnail(): ?array
    {
        return app(\App\Services\MenuThumbnails::class)->urls($this->image);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
