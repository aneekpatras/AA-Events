<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCategory extends Model
{
    use HasSortOrder;

    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];

    protected static function booted(): void
    {
        // URL name is made once from the category name (stays stable if the name is edited later).
        static::creating(function (self $c) {
            if (empty($c->slug)) {
                $base = \Illuminate\Support\Str::slug($c->name) ?: 'category';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) { $slug = "{$base}-{$i}"; }
                $c->slug = $slug;
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
