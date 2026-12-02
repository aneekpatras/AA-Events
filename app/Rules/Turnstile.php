<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Cloudflare Turnstile check. Completely off unless TURNSTILE_SECRET_KEY is set in .env. */
class Turnstile implements ValidationRule
{
    public static function enabled(): bool
    {
        return filled(config('aa.turnstile.secret')) && filled(config('aa.turnstile.site_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        try {
            $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('aa.turnstile.secret'),
                'response' => (string) $value,
                'remoteip' => request()->ip(),
            ])->json('success') === true;
        } catch (Throwable) {
            $ok = false;
        }

        if (! $ok) {
            $fail('Please complete the "I am human" check and try again.');
        }
    }
}
