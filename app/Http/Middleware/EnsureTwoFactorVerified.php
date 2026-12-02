<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs AFTER the normal admin login. A logged-in admin can reach nothing in the panel
 * until they have entered the emailed code (or this browser is a trusted device).
 */
class EnsureTwoFactorVerified
{
    public const SESSION_KEY = 'two_factor_passed_for';

    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->session()->get(self::SESSION_KEY) === $user->id) {
            return $next($request);
        }

        if ($this->twoFactor->isTrusted($user, $request->cookie(TwoFactorService::TRUST_COOKIE))) {
            $request->session()->put(self::SESSION_KEY, $user->id);

            return $next($request);
        }

        // Livewire / AJAX calls cannot follow a redirect nicely: tell them the session needs verifying.
        if ($request->expectsJson() || $request->header('X-Livewire')) {
            abort(403, 'Two-step verification required.');
        }

        return redirect()->route('two-factor.challenge');
    }
}
