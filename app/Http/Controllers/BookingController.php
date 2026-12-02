<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Mail\CustomerConfirmedAdminMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\DiscountTier;
use App\Models\MenuCategory;
use App\Services\BookingService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function create(SettingsService $settings)
    {
        $categories = MenuCategory::active()->with(['items' => fn ($q) => $q->active()])->orderBy('sort_order')->get()
            ->filter(fn ($c) => $c->items->isNotEmpty())->values();

        return view('pages.booking', [
            'categories' => $categories,
            // Data for the live estimate (display only: the server recalculates on submit).
            'menuData' => $categories->flatMap->items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'price' => $i->price])->values(),
            'tiers' => DiscountTier::active()->orderBy('min_cups')->get(['min_cups', 'discount_percent']),
            'eventTypes' => EventType::options(),
            'areas' => config('aa.areas'),
            'earliest' => now()->startOfDay()->addDays($settings->minLeadDays())->toDateString(),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $token = $request->string('idempotency_token')->value();

        // Same form submitted twice (double tap, refresh): show the original booking instead of creating another.
        if ($existing = Booking::where('idempotency_token', $token)->first()) {
            return $this->toSuccess($existing);
        }

        // Honeypot: bots get a believable redirect to the booking page; nothing is saved or sent.
        if ($request->filled('website')) {
            return redirect()->route('booking.create');
        }

        return $this->toSuccess($bookings->create($request->validated(), $request->ip()));
    }

    public function success(Booking $booking, BookingService $bookings, SettingsService $settings)
    {
        return view('pages.booking-success', [
            'booking' => $booking->load('items'),
            'whatsappUrl' => $settings->whatsappUrl($bookings->whatsappMessage($booking)),
            'receiptUrl' => $settings->whatsappUrl($bookings->receiptMessage($booking)),
            'accounts' => \App\Models\PaymentAccount::active()->get(),
        ]);
    }

    /** Step 1 (GET): only shows a button, so email scanners that open links cannot confirm anything. */
    public function confirmShow(Request $request, string $reference, SettingsService $settings)
    {
        return $this->confirmPage($request, $reference, $settings, false);
    }

    /** Step 2 (POST, CSRF + signed): records "customer confirmed". Never changes the booking status. */
    public function confirmStore(Request $request, string $reference, SettingsService $settings)
    {
        return $this->confirmPage($request, $reference, $settings, true);
    }

    private function confirmPage(Request $request, string $reference, SettingsService $settings, bool $save)
    {
        $booking = $request->hasValidSignature() ? Booking::with('items')->where('reference', $reference)->first() : null;

        if (! $booking) {
            return response()->view('pages.booking-confirm', ['state' => 'invalid', 'booking' => null, 'whatsappUrl' => $settings->whatsappUrl('Hi AA Events! My booking link has expired.')], 403);
        }
        $wa = $settings->whatsappUrl('Hi AA Events! My booking reference is '.$booking->reference);

        if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Completed], true)) {
            return view('pages.booking-confirm', ['state' => 'closed', 'booking' => $booking, 'whatsappUrl' => $wa]);
        }

        if ($save && ! $booking->customer_confirmed_at) {
            // Atomic: only the first click wins, so the admin gets exactly one email. Skips model events on purpose.
            $first = Booking::whereKey($booking->id)->whereNull('customer_confirmed_at')
                ->update(['customer_confirmed_at' => now(), 'customer_confirmed_ip' => $request->ip()]) === 1;
            $booking->refresh();
            if ($first && ($to = $settings->notificationEmail())) {
                Mail::to($to)->queue(new CustomerConfirmedAdminMail($booking));
            }
        }

        return view('pages.booking-confirm', ['state' => $booking->customer_confirmed_at ? 'done' : 'ask', 'booking' => $booking, 'whatsappUrl' => $wa]);
    }

    private function toSuccess(Booking $booking): RedirectResponse
    {
        // Signed URL: only someone who just booked can open the page (references can't be guessed).
        return redirect()->to(\URL::signedRoute('booking.success', ['booking' => $booking->reference]));
    }
}
