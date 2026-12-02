<?php

use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\SeoPageController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/menu', MenuController::class)->name('menu');
Route::get('/gallery', GalleryController::class)->name('gallery');
Route::get('/about', AboutController::class)->name('about');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::post('/quick-enquiry', [\App\Http\Controllers\QuickEnquiryController::class, 'store'])->middleware('throttle:quick-enquiry')->name('quick-enquiry.store');

Route::get('/book-now', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book-now', [BookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
Route::get('/booking/{reference}/confirm', [BookingController::class, 'confirmShow'])->middleware('throttle:30,1')->name('booking.confirm');
Route::post('/booking/{reference}/confirm', [BookingController::class, 'confirmStore'])->middleware('throttle:10,1')->name('booking.confirm.store');
Route::get('/booking/{booking}/confirmation', [BookingController::class, 'success'])->middleware('signed')->name('booking.success');
Route::get('/terms', fn () => view('pages.terms'))->name('terms');

Route::get('/privacy-policy', [\App\Http\Controllers\LegalPageController::class, 'privacy'])->name('privacy');

// Admin two-step verification (after the normal Filament login).
Route::prefix(config('app.admin_path'))
    ->middleware(['web', 'auth', \App\Http\Middleware\NoIndexHeader::class])
    ->group(function () {
        Route::get('/verify', [TwoFactorController::class, 'show'])->name('two-factor.challenge');
        Route::post('/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:two-factor-verify')->name('two-factor.verify');
        Route::post('/verify/resend', [TwoFactorController::class, 'resend'])->middleware('throttle:two-factor-resend')->name('two-factor.resend');
        Route::post('/verify/cancel', [TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
    });

// Landing + area pages (editable in the control panel). Must stay LAST: it only matches slugs of active SEO pages, otherwise 404.
Route::get('/{slug}', [SeoPageController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('seo.page');
