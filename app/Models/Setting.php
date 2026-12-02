<?php

namespace App\Models;

use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        // Any change in the admin panel shows up on the site immediately.
        static::saved(fn () => SettingsService::flush());
        static::deleted(fn () => SettingsService::flush());
    }
}
