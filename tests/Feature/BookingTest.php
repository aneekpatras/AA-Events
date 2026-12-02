<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Mail\BookingAdminAlertMail;
use App\Mail\BookingReceivedMail;
use App\Mail\BookingStatusMail;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\DiscountTier;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Services\SettingsService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $chai;   // Rs. 200
    private MenuItem $latte;  // Rs. 300

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        config(['aa.notify_email' => 'owner@example.com', 'aa.turnstile.secret' => null, 'aa.turnstile.site_key' => null]);
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
        $this->chai = MenuItem::where('name', 'Karak Chai')->first();
        $this->latte = MenuItem::where('name', 'Café Latte')->first();
    }

    private function payload(array $o = []): array
    {
        static $n = 0;

        return array_merge([
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(5)->toDateString(), 'event_type' => 'mehndi',
            'area' => 'DHA', 'venue' => 'Rose Marquee, Phase 5', 'guests' => 150, 'event_start_time' => '18:00', 'event_end_time' => '22:00',
            'drinks' => [$this->chai->id => 10, $this->latte->id => 5],
            'notes' => 'Evening event', 'idempotency_token' => 'tok-'.(++$n),
        ], $o);
    }

    private bool $throttle = false;

    private function book(array $o = [])
    {
        if (! $this->throttle) { app('cache')->store('array')->flush(); } // tests aren't rate-limited unless they say so
        return $this->from('/book-now')->post('/book-now', $this->payload($o));
    }

    // ---------- happy path & pricing ----------

    public function test_valid_booking_is_saved_pending_with_server_side_price_and_redirects_to_signed_success_page(): void
    {
        // The browser lies about prices: these fields must be ignored.
        $res = $this->book(['estimated_total' => 1, 'total_cups' => 999, 'discount_percent' => 90, 'status' => 'confirmed']);

        $b = Booking::firstOrFail();
        $this->assertSame(BookingStatus::Pending, $b->status);
        $this->assertSame(15, $b->total_cups);
        $this->assertSame(10 * 200 + 5 * 300, $b->estimated_total); // 3500, no discount below the first tier
        $this->assertSame(0, $b->discount_percent);
        $this->assertSame('03011234567', $b->phone);
        $this->assertCount(2, $b->items);
        $this->assertSame(200, $b->items->firstWhere('item_name', 'Karak Chai')->unit_price);

        $res->assertRedirect();
        $this->assertStringContainsString('/booking/'.$b->reference.'/confirmation', $res->headers->get('Location'));
        $this->assertStringContainsString('signature=', $res->headers->get('Location'));
    }

    public function test_price_uses_database_price_not_a_stale_browser_price(): void
    {
        $this->chai->update(['price' => 250]);
        $this->book(['drinks' => [$this->chai->id => 10]]);

        $this->assertSame(2500, Booking::first()->estimated_total);
    }

    public function test_discount_tiers_apply_at_their_boundaries(): void
    {
        $p = app(PricingService::class);
        $this->assertSame(0, $p->quote([$this->latte->id => 49])['discount_percent']);
        $this->assertSame(5, $p->quote([$this->latte->id => 50])['discount_percent']);
        $this->assertSame(8, $p->quote([$this->latte->id => 100])['discount_percent']);
        $this->assertSame(15, $p->quote([$this->latte->id => 999])['discount_percent']);

        $q = $p->quote([$this->latte->id => 50]);
        $this->assertSame(15000, $q['subtotal']);
        $this->assertSame(750, $q['discount_amount']);
        $this->assertSame(14250, $q['total']);
    }

    public function test_inactive_tiers_and_items_are_ignored_in_pricing(): void
    {
        DiscountTier::where('min_cups', 50)->update(['is_active' => false]);
        $this->latte->update(['is_active' => false]);
        $p = app(PricingService::class);

        $this->assertSame(0, $p->quote([$this->chai->id => 60])['discount_percent']);
        $this->assertSame(0, $p->quote([$this->latte->id => 60])['cups']);
    }

    // ---------- reference numbers ----------

    public function test_references_are_sequential_unique_and_restart_each_year(): void
    {
        $this->travelTo('2026-12-30 10:00');
        $this->book(); $this->book();
        $this->assertSame(['AAE-2026-0001', 'AAE-2026-0002'], Booking::orderBy('id')->pluck('reference')->all());

        $this->travelTo('2027-01-02 10:00');
        $this->book();
        $this->assertSame('AAE-2027-0001', Booking::orderByDesc('id')->value('reference'));
    }

    public function test_reference_generator_never_repeats_even_when_called_back_to_back(): void
    {
        $refs = collect(range(1, 30))->map(fn () => app(BookingService::class)->nextReference());
        $this->assertCount(30, $refs->unique());
    }

    public function test_database_refuses_duplicate_references(): void
    {
        $this->book();
        $this->expectException(\Illuminate\Database\QueryException::class);
        Booking::first()->replicate()->fill(['idempotency_token' => 'other'])->save();
    }

    // ---------- validation ----------

    public function test_minimum_cups_are_enforced_from_settings(): void
    {
        $this->book(['drinks' => [$this->chai->id => 9]])->assertSessionHasErrors('drinks');
        $this->assertDatabaseCount('bookings', 0);

        $this->book(['drinks' => [$this->chai->id => 5, $this->latte->id => 5]])->assertSessionHasNoErrors(); // 10 total across drinks

        Setting::where('key', 'min_cups')->update(['value' => '20']); SettingsService::flush();
        $this->book(['drinks' => [$this->chai->id => 15]])->assertSessionHasErrors('drinks');
    }

    public function test_unknown_or_inactive_drinks_are_rejected(): void
    {
        $this->latte->update(['is_active' => false]);
        $this->book(['drinks' => [$this->chai->id => 10, $this->latte->id => 5]])->assertSessionHasErrors('drinks');
        $this->book(['drinks' => [99999 => 20]])->assertSessionHasErrors('drinks');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_past_today_and_too_soon_dates_are_rejected_but_the_lead_time_boundary_is_allowed(): void
    {
        $this->book(['event_date' => now()->subDay()->toDateString()])->assertSessionHasErrors('event_date');
        $this->book(['event_date' => now()->toDateString()])->assertSessionHasErrors('event_date');
        $this->book(['event_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('event_date'); // default lead = 2 days
        $this->assertDatabaseCount('bookings', 0);

        $this->book(['event_date' => now()->addDays(2)->toDateString()])->assertSessionHasNoErrors();

        Setting::where('key', 'min_lead_days')->update(['value' => '7']); SettingsService::flush();
        $this->book(['event_date' => now()->addDays(6)->toDateString()])->assertSessionHasErrors('event_date');
        $this->book(['event_date' => now()->addDays(7)->toDateString()])->assertSessionHasNoErrors();
    }

    public function test_bad_date_formats_are_rejected(): void
    {
        $this->book(['event_date' => 'tomorrow'])->assertSessionHasErrors('event_date');
        $this->book(['event_date' => '31-12-2030'])->assertSessionHasErrors('event_date');
    }

    public function test_blocked_dates_are_rejected(): void
    {
        $date = now()->addDays(10)->toDateString();
        BlockedDate::create(['date' => $date, 'reason' => 'Private']);

        $this->book(['event_date' => $date])->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('bookings', 0);
        $this->book(['event_date' => now()->addDays(11)->toDateString()])->assertSessionHasNoErrors();
    }

    public function test_max_bookings_per_day_is_respected_and_cancelled_ones_do_not_count(): void
    {
        $date = now()->addDays(10)->toDateString();
        // default: unlimited
        $this->book(['event_date' => $date]); $this->book(['event_date' => $date]);
        $this->assertDatabaseCount('bookings', 2);

        Setting::where('key', 'max_bookings_per_day')->update(['value' => '2']); SettingsService::flush();
        $this->book(['event_date' => $date])->assertSessionHasErrors('event_date');
        $this->assertDatabaseCount('bookings', 2);

        Booking::first()->update(['status' => BookingStatus::Cancelled]);
        $this->book(['event_date' => $date])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_required_fields_phone_area_lahore_and_other_event_text(): void
    {
        $this->book(['name' => '', 'email' => 'bad', 'phone' => '12345', 'venue' => '', 'guests' => 0])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'venue', 'guests']);
        $this->book(['area' => 'Karachi'])->assertSessionHasErrors('area');
        $this->book(['event_type' => 'other', 'event_type_other' => ''])->assertSessionHasErrors('event_type_other');
        $this->book(['event_type' => 'nonsense'])->assertSessionHasErrors('event_type');
        $this->assertDatabaseCount('bookings', 0);

        $this->book(['event_type' => 'other', 'event_type_other' => 'Engagement lunch'])->assertSessionHasNoErrors();
        $this->assertSame('Engagement lunch', Booking::first()->eventTypeLabel());
    }

    // ---------- spam protection & double submit ----------

    public function test_honeypot_saves_and_sends_nothing(): void
    {
        $this->book(['website' => 'http://spam.example'])->assertRedirect(route('booking.create'));
        $this->assertDatabaseCount('bookings', 0);
        Mail::assertNothingQueued();
    }

    public function test_same_form_submitted_twice_creates_only_one_booking_and_one_set_of_emails(): void
    {
        $p = $this->payload(['idempotency_token' => 'same-token']);
        $a = $this->post('/book-now', $p);
        $b = $this->post('/book-now', $p);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertSame(strtok($a->headers->get('Location'), '?'), strtok($b->headers->get('Location'), '?'));
        Mail::assertQueued(BookingReceivedMail::class, 1);
    }

    public function test_rate_limit_stops_the_fourth_request_in_a_minute_with_a_friendly_error(): void
    {
        $this->throttle = true;
        foreach (range(1, 3) as $_) { $this->book(); }
        $this->book()->assertSessionHasErrors('booking');
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_turnstile_when_enabled_blocks_failed_checks_and_allows_passed_ones(): void
    {
        config(['aa.turnstile.secret' => 's', 'aa.turnstile.site_key' => 'k']);

        Http::fake(['challenges.cloudflare.com/*' => fn ($req) => Http::response(['success' => $req['response'] === 'good'])]);
        $this->book(['cf-turnstile-response' => 'bad'])->assertSessionHasErrors('cf-turnstile-response');
        $this->book()->assertSessionHasErrors('cf-turnstile-response'); // missing token
        $this->assertDatabaseCount('bookings', 0);

        $this->book(['cf-turnstile-response' => 'good'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_turnstile_is_off_by_default(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings', 1);
    }

    // ---------- emails ----------

    public function test_customer_and_admin_emails_are_queued_with_booking_details_and_policies(): void
    {
        $this->book();
        $b = Booking::first();

        Mail::assertQueued(BookingReceivedMail::class, fn ($m) => $m->hasTo('sara@example.com'));
        Mail::assertQueued(BookingAdminAlertMail::class, fn ($m) => $m->hasTo('owner@example.com') && $m->hasReplyTo('sara@example.com'));

        $customer = (new BookingReceivedMail($b))->render();
        foreach ([$b->reference, 'Karak Chai', 'Rs. 3,500', 'We will message you on WhatsApp to confirm your date and final price.', 'Estimated total', 'CONFIRM MY BOOKING REQUEST', 'wa.me/923018160621', 'Advance payment', 'Cancellation'] as $text) {
            $this->assertStringContainsString($text, $customer);
        }
        $this->assertStringContainsString('Sara Khan', (new BookingAdminAlertMail($b))->render());
    }

    public function test_no_admin_alert_when_no_notification_email_is_set(): void
    {
        config(['aa.notify_email' => null]);
        $this->book();
        Mail::assertQueued(BookingReceivedMail::class, 1);
        Mail::assertNotQueued(BookingAdminAlertMail::class);
    }

    public function test_status_emails_go_out_only_for_confirmed_and_cancelled(): void
    {
        $this->book();
        $b = Booking::first();
        Mail::assertNotQueued(BookingStatusMail::class); // creating a booking sends no status mail

        $b->update(['status' => BookingStatus::Confirmed]);
        Mail::assertQueued(BookingStatusMail::class, fn ($m) => $m->status === BookingStatus::Confirmed && $m->hasTo('sara@example.com'));

        $b->update(['internal_notes' => 'called customer']); // not a status change
        $b->update(['status' => BookingStatus::Completed]);
        Mail::assertQueued(BookingStatusMail::class, 1);

        $b->update(['status' => BookingStatus::Cancelled]);
        Mail::assertQueued(BookingStatusMail::class, fn ($m) => $m->status === BookingStatus::Cancelled);
        Mail::assertQueued(BookingStatusMail::class, 2);

        $this->assertStringContainsString('is confirmed', (new BookingStatusMail($b, BookingStatus::Confirmed))->render());
        $this->assertStringContainsString('has been cancelled', (new BookingStatusMail($b, BookingStatus::Cancelled))->render());
    }

    // ---------- pages ----------

    public function test_booking_page_shows_form_minimum_and_estimate_disclaimer(): void
    {
        $this->get('/book-now')->assertOk()
            ->assertSee('4. Price estimate (optional)')->assertSee('Estimate only. Final quantity and price are agreed after we talk.')
            ->assertSee('Karak Chai')->assertSee('name="idempotency_token"', false);
    }

    public function test_success_page_needs_a_signed_link_and_whatsapp_message_has_all_details(): void
    {
        $this->book();
        $b = Booking::first();

        $this->get('/booking/'.$b->reference.'/confirmation')->assertForbidden();

        $html = $this->get(URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertOk()
            ->assertSee($b->reference)->assertSee('Advance to pay')->assertDontSee('Final price is confirmed with you on WhatsApp')->assertDontSee('not confirmed until we reply')->getContent();

        preg_match('/href="(https:\/\/wa\.me\/923018160621\?text=Hi%20AA%20Events%21%20I%20just[^"]+)"/', $html, $m);
        $this->assertNotEmpty($m, 'WhatsApp button with wa.me/923018160621 expected');
        $text = urldecode(html_entity_decode($m[1]));
        foreach ([$b->reference, 'Sara Khan', 'Rose Marquee', 'Karak Chai x 10', 'Café Latte x 5', '15 cups', 'Rs. 3,500', 'Evening event'] as $needle) {
            $this->assertStringContainsString($needle, $text);
        }
    }

    public function test_terms_page_shows_admin_editable_policies(): void
    {
        Setting::where('key', 'cancellation_policy')->update(['value' => 'Cancel 7 days before for a refund.']); SettingsService::flush();
        $this->get('/terms')->assertOk()->assertSee('Cancel 7 days before for a refund.')->assertSee('10 cups');
    }

    public function test_booking_without_an_email_is_saved_and_no_customer_email_is_sent(): void
    {
        $this->book(['email' => ''])->assertSessionHasNoErrors();

        $b = Booking::firstOrFail();
        $this->assertNull($b->email);
        Mail::assertNotQueued(BookingReceivedMail::class);
        Mail::assertQueued(BookingAdminAlertMail::class); // the owner is still told, and the alert has no reply-to
    }

    public function test_booking_with_an_email_still_sends_the_customer_email(): void
    {
        $this->book(['email' => 'sara@example.com']);
        Mail::assertQueued(BookingReceivedMail::class, fn ($m) => $m->hasTo('sara@example.com'));
    }

    public function test_booking_page_shows_email_as_optional(): void
    {
        $this->get('/book-now')->assertOk()->assertSee('(optional)', false)->assertDontSee('id="email" name="email" type="email" inputmode="email" value="" required', false);
    }
}
