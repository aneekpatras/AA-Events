<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin permissions: owner can do everything, staff can add/edit but never delete.
        foreach ([\App\Models\Booking::class, \App\Models\MenuItem::class, \App\Models\MenuCategory::class, \App\Models\DiscountTier::class, \App\Models\GalleryImage::class, \App\Models\Testimonial::class, \App\Models\Faq::class, \App\Models\Page::class, \App\Models\ContactMessage::class, \App\Models\BlockedDate::class, \App\Models\PaymentAccount::class] as $model) {
            Gate::policy($model, \App\Policies\StaffPolicy::class);
        }
        Gate::policy(\App\Models\User::class, \App\Policies\UserPolicy::class);

        // Every public view gets $site (phone, WhatsApp, min cups...). The service is lazy and cached.
        View::composer(['layouts.*', 'partials.*', 'components.*', 'emails.*', 'home', 'pages.*', 'coming-soon', 'errors.*', 'errors::*'],
            fn ($view) => $view->with('site', app(SettingsService::class)));

        // Contact form: max 2 per minute and 5 per hour per visitor, with a friendly message instead of a bare 429 page.
        $tooMany = fn () => back()->withInput()->withErrors(['message' => 'You have sent several messages recently. Please wait a little while, or message us on WhatsApp.']);
        RateLimiter::for('contact', fn (Request $r) => [
            Limit::perMinute(2)->by('contact-m|'.$r->ip())->response($tooMany),
            Limit::perHour(5)->by('contact-h|'.$r->ip())->response($tooMany),
        ]);

        // Quick enquiry popup (JSON): 3 per minute and 10 per hour per visitor.
        $tooManyQuick = fn () => response()->json(['message' => 'Too many requests. Please wait a little, or message us on WhatsApp.'], 429);
        RateLimiter::for('quick-enquiry', fn (Request $r) => [
            Limit::perMinute(3)->by('qe-m|'.$r->ip())->response($tooManyQuick),
            Limit::perHour(10)->by('qe-h|'.$r->ip())->response($tooManyQuick),
        ]);

        // Booking form: 3 per minute and 10 per hour per visitor.
        $tooManyBookings = fn () => back()->withInput()->withErrors(['booking' => 'You have sent several booking requests recently. Please wait a little while, or message us on WhatsApp to book.']);
        RateLimiter::for('booking', fn (Request $r) => [
            Limit::perMinute(3)->by('booking-m|'.$r->ip())->response($tooManyBookings),
            Limit::perHour(10)->by('booking-h|'.$r->ip())->response($tooManyBookings),
        ]);

        // Separate counters so "verify" attempts never use up the "resend" allowance (and vice versa).
        RateLimiter::for('two-factor-verify', fn (Request $r) => Limit::perMinute(10)->by('2fa-verify|'.($r->user()?->id ?? $r->ip())));
        RateLimiter::for('two-factor-resend', fn (Request $r) => Limit::perMinute(6)->by('2fa-resend|'.($r->user()?->id ?? $r->ip())));
    }
}
