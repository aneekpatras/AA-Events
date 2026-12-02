<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Safety headers on every page; trusted proxies only when you list them (TRUSTED_PROXIES=* behind Cloudflare/most shared hosts).
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Anyone not logged in who hits an admin-only route is sent to the admin login.
        $middleware->redirectGuestsTo(fn () => '/'.config('app.admin_path').'/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
