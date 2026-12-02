<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Page extends Model
{
    public const NAV_CACHE_KEY = 'seo_nav_pages';
    public const SITEMAP_CACHE_KEY = 'sitemap_xml';

    protected $fillable = [
        'slug', 'type', 'title', 'heading', 'intro', 'content', 'faqs', 'extras',
        'meta_title', 'meta_description', 'og_image', 'is_active',
    ];

    protected static function booted(): void
    {
        // Footer / menu links and the sitemap always reflect the latest edits.
        $flush = fn () => Cache::forget(self::NAV_CACHE_KEY) | Cache::forget(self::SITEMAP_CACHE_KEY);
        static::saved($flush);
        static::deleted($flush);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'faqs' => 'array', 'extras' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Landing + area pages that are public (used by routes, sitemap, footer and menu). */
    public function scopeSeoPublic(Builder $query): Builder
    {
        return $query->active()->whereIn('type', ['landing', 'area']);
    }

    /** Cached [services, areas] link lists for the menu and footer: [{path, title, label}]. */
    public static function navLinks(): array
    {
        return Cache::remember(self::NAV_CACHE_KEY, 3600, function () {
            $pages = static::seoPublic()->orderBy('title')->get(['slug', 'type', 'title']);
            $row = fn ($p) => [
                'path' => '/'.$p->slug,
                'title' => $p->title,
                'label' => $p->type === 'area'
                    ? preg_replace('/, Lahore$/', '', \Illuminate\Support\Str::after($p->title, 'Coffee Stall in '))
                    : $p->title,
            ];

            return [
                'services' => $pages->where('type', 'landing')->map($row)->values()->all(),
                'areas' => $pages->where('type', 'area')->map($row)->values()->all(),
            ];
        });
    }

    /** Public path, e.g. "/coffee-stall-for-wedding-lahore". */
    public function path(): string
    {
        return '/'.$this->slug;
    }

    public function url(): string
    {
        return \App\Support\Seo::absolute($this->slug);
    }

    /** Question/answer pairs with empty rows removed. */
    public function faqItems(): array
    {
        return collect($this->faqs ?? [])
            ->filter(fn ($f) => filled($f['question'] ?? null) && filled($f['answer'] ?? null))
            ->values()->all();
    }
}
