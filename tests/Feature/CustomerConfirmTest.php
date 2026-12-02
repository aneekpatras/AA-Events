<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Mail\BookingReceivedMail;
use App\Mail\BookingStatusMail;
use App\Mail\CustomerConfirmedAdminMail;
use App\Models\Booking;
use App\Models\MenuItem;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerConfirmTest extends TestCase
{
    use RefreshDatabase;

    private Booking $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        config(['aa.notify_email' => 'owner@example.com']);
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
        $this->b = Booking::create([
            'reference' => 'AAE-2026-0099', 'idempotency_token' => 't1', 'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(9)->toDateString(), 'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee',
            'guests' => 100, 'total_cups' => 10, 'discount_percent' => 0, 'estimated_total' => 2000, 'has_estimate' => true, 'advance_amount' => 600, 'advance_percent' => 30, 'status' => BookingStatus::Pending,
        ]);
        $this->b->items()->create(['menu_item_id' => MenuItem::first()->id, 'item_name' => 'Karak Chai', 'quantity' => 10, 'unit_price' => 200]);
    }

    private function url(): string
    {
        return $this->b->customerConfirmUrl();
    }

    public function test_received_email_has_new_line_button_link_and_no_old_paragraph(): void
    {
        $html = (new BookingReceivedMail($this->b))->render();

        $this->assertStringNotContainsString('Estimated price.', $html);
        $this->assertStringNotContainsString('not confirmed', $html);
        $this->assertStringContainsString('We will message you on WhatsApp to confirm your date and final price.', $html);
        $this->assertStringContainsString('Estimated total', $html);
        $this->assertStringContainsString('CONFIRM MY BOOKING REQUEST', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, '/booking/AAE-2026-0099/confirm?'), 'button and plain text link');
        $this->assertStringContainsString('expires=', $html);
    }

    public function test_confirmed_and_cancelled_emails_do_not_carry_the_estimate_paragraph(): void
    {
        foreach ([BookingStatus::Confirmed, BookingStatus::Cancelled] as $s) {
            $html = (new BookingStatusMail($this->b, $s))->render();
            $this->assertStringNotContainsString('Estimated price.', $html);
            $this->assertStringNotContainsString('not confirmed until', $html);
        }
    }

    public function test_opening_the_link_only_shows_a_button_and_changes_nothing(): void
    {
        $this->get($this->url())->assertOk()->assertSee('Yes, confirm')->assertSee('AAE-2026-0099');

        $this->assertNull($this->b->fresh()->customer_confirmed_at);
        Mail::assertNotQueued(CustomerConfirmedAdminMail::class);
    }

    public function test_post_confirms_once_keeps_status_pending_and_alerts_admin_once(): void
    {
        $this->post($this->url())->assertOk()->assertSee('confirmed from your side')->assertSee('finalise the date and price');

        $b = $this->b->fresh();
        $this->assertNotNull($b->customer_confirmed_at);
        $this->assertNotNull($b->customer_confirmed_ip);
        $this->assertSame(BookingStatus::Pending, $b->status);
        Mail::assertNotQueued(BookingStatusMail::class);
        Mail::assertQueued(CustomerConfirmedAdminMail::class, 1);
        Mail::assertQueued(CustomerConfirmedAdminMail::class, fn ($m) => $m->hasTo('owner@example.com'));

        $first = $b->customer_confirmed_at;
        $this->travel(2)->hours();
        $this->post($this->url())->assertOk()->assertSee('confirmed from your side'); // clicking again is safe
        $this->get($this->url())->assertOk()->assertSee('Thank you');
        $this->assertTrue($first->equalTo($this->b->fresh()->customer_confirmed_at));
        Mail::assertQueued(CustomerConfirmedAdminMail::class, 1);
    }

    public function test_admin_email_has_reference_name_phone_and_whatsapp_button(): void
    {
        $html = (new CustomerConfirmedAdminMail($this->b))->render();
        foreach (['AAE-2026-0099', 'Sara Khan', '0301-1234567', 'WHATSAPP CUSTOMER', 'wa.me/923011234567', 'pending'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
    }

    public function test_tampered_wrong_reference_and_expired_links_are_rejected_politely(): void
    {
        $tampered = str_replace('AAE-2026-0099', 'AAE-2026-0001', $this->url());
        $this->get($tampered)->assertForbidden()->assertSee('expired')->assertSee('wa.me');
        $this->post($tampered)->assertForbidden();
        $this->get('/booking/AAE-2026-0099/confirm')->assertForbidden(); // no signature at all

        $url = $this->url();
        $this->travel(15)->days();
        $this->get($url)->assertForbidden()->assertSee('wa.me');
        $this->post($url)->assertForbidden();

        $this->assertNull($this->b->fresh()->customer_confirmed_at);
        Mail::assertNotQueued(CustomerConfirmedAdminMail::class);
    }

    public function test_cancelled_or_completed_bookings_are_not_changed(): void
    {
        foreach ([BookingStatus::Cancelled, BookingStatus::Completed] as $s) {
            $this->b->forceFill(['status' => $s])->saveQuietly();
            $this->post($this->url())->assertOk()->assertSee('no longer open');
            $this->assertNull($this->b->fresh()->customer_confirmed_at);
            $this->assertSame($s, $this->b->fresh()->status);
        }
        Mail::assertNotQueued(CustomerConfirmedAdminMail::class);
    }

    public function test_the_post_is_csrf_protected_and_rate_limited(): void
    {
        $this->assertStringContainsString('name="_token"', $this->get($this->url())->getContent());

        // Laravel skips the CSRF check while testing, so confirm the route sits in the "web" group that enforces it.
        $mw = app('router')->getRoutes()->getByName('booking.confirm.store')->gatherMiddleware();
        $this->assertContains('web', $mw);
        $this->assertNull(app('router')->getRoutes()->getByName('booking.confirm.store')->getAction('excluded_middleware'));
        $this->assertSame('POST', app('router')->getRoutes()->getByName('booking.confirm.store')->methods()[0]);
        $this->assertSame('GET', app('router')->getRoutes()->getByName('booking.confirm')->methods()[0]);
    }

    public function test_admin_list_shows_customer_confirmed_badge_and_filter(): void
    {
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        $this->actingAs(\App\Models\User::factory()->superAdmin()->create());
        $this->b->forceFill(['customer_confirmed_at' => now()])->saveQuietly();
        $other = $this->b->replicate()->forceFill(['reference' => 'AAE-2026-0098', 'idempotency_token' => 't2', 'customer_confirmed_at' => null]);
        $other->saveQuietly();

        \Livewire\Livewire::test(\App\Filament\Resources\Bookings\Pages\ListBookings::class)
            ->assertTableColumnFormattedStateSet('customer_confirmed_at', 'Not yet', record: $other)
            ->filterTable('customer_confirmed_at', true)->assertCanSeeTableRecords([$this->b])->assertCanNotSeeTableRecords([$other])
            ->filterTable('customer_confirmed_at', false)->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$this->b]);
    }

    public function test_confirm_post_is_throttled(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
        $codes = collect(range(1, 12))->map(fn () => $this->post($this->url())->getStatusCode());
        $this->assertContains(429, $codes->all());
    }
}
