<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasSortOrder;

    protected $fillable = ['name', 'event_type', 'quote', 'rating', 'is_verified', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_verified' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
