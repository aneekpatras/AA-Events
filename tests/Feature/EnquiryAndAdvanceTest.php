<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\PaymentAccounts\Pages\ManagePaymentAccounts;
use App\Mail\BookingAdminAlertMail;
use App\Mail\BookingPaymentDetailsMail;
use App\Mail\BookingReceivedMail;
use App\Mail\BookingStatusMail;
use App\Models\Booking;
use App\Models\MenuItem;
use App\Models\PaymentAccount;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PaymentAccountSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EnquiryAndAdvanceTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $chai; // Rs. 200

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        \Illuminate\Support\Facades\Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['aa.notify_email' => 'owner@example.com', 'aa.turnstile.secret' => null, 'aa.turnstile.site_key' => null]);
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
        $this->chai = MenuItem::where('name', 'Karak Chai')->first();
        PaymentAccount::create(['type' => 'bank', 'bank_name' => 'Test Bank', 'account_title' => 'Test Title', 'account_number' => 'TEST-ACC-111', 'iban' => 'PKTEST0000', 'qr_path' => 'payments/qr.png', 'sort_order' => 1]);
        PaymentAccount::create(['type' => 'jazzcash', 'bank_name' => 'Hidden Wallet', 'account_title' => 'Hidden', 'account_number' => 'HIDDEN-999', 'sort_order' => 2, 'is_active' => false]);
    }

    private function payload(array $o = []): array
    {
        static $n = 0;

        return array_merge([
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(5)->toDateString(), 'event_type' => 'mehndi',
            'area' => 'DHA', 'venue' => 'Rose Marquee, Phase 5', 'guests' => 150,
            'notes' => 'Evening event', 'idempotency_token' => 'enq-'.(++$n),
        ], $o);
    }

    private function book(array $o = [])
    {
        app('cache')->store('array')->flush();

        return $this->from('/book-now')->post('/book-now', $this->payload($o));
    }

    private function drinks(int $cups): array
    {
        return ['drinks' => [$this->chai->id => $cups]];
    }

    private function settingsSave(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => (string) $v]);
        }
        Cache::flush();
        app()->forgetInstance(SettingsService::class);
    }

    // ---------------- 2. all of Lahore ----------------

    public function test_wording_says_all_of_lahore_and_area_pages_say_not_only_the_area(): void
    {
        $this->seed(\Database\Seeders\SeoPagesSeeder::class);
        $this->get('/book-now')->assertSee('We serve all of Lahore');
        $this->get('/contact')->assertSee('All of Lahore');
        $area = \App\Models\Page::where('type', 'area')->firstOrFail();
        $name = \Illuminate\Support\Str::of($area->title)->after('Coffee Stall in ')->before(', Lahore')->toString();
        $this->get('/'.$area->slug)->assertOk()->assertSee('We serve all of Lahore, not only '.$name)->assertSee('Popular areas in Lahore (we serve all of Lahore)');
        $this->get('/')->assertSee('Popular areas in Lahore (we serve all of Lahore)', false);
    }

    // ---------------- 3. drinks are optional ----------------

    public function test_no_drinks_is_saved_as_an_enquiry_with_no_price_and_no_advance(): void
    {
        $this->book()->assertSessionHasNoErrors(); // no "drinks" field at all
        $b = Booking::firstOrFail();

        $this->assertFalse($b->has_estimate);
        $this->assertSame(0, $b->total_cups);
        $this->assertNull($b->estimated_total);
        $this->assertSame(0, $b->discount_percent);
        $this->assertNull($b->advance_amount);
        $this->assertNull($b->advance_percent);
        $this->assertSame(0, $b->items()->count());
        $this->assertSame(BookingStatus::Pending, $b->status);

        $this->book(['drinks' => [$this->chai->id => 0]])->assertSessionHasNoErrors(); // zero cups = no drinks too
        $this->assertSame(2, Booking::where('has_estimate', false)->count());
    }

    public function test_one_to_nine_cups_are_rejected_and_ten_or_more_are_priced_on_the_server(): void
    {
        foreach ([1, 5, 9] as $n) {
            $this->book($this->drinks($n))->assertSessionHasErrors('drinks');
        }
        $this->assertSame(0, Booking::count());

        $this->book($this->drinks(10) + ['estimated_total' => 1, 'total_cups' => 999, 'discount_percent' => 90, 'has_estimate' => 0, 'advance_amount' => 1, 'advance_percent' => 5, 'advance_received' => 1, 'status' => 'confirmed']);
        $b = Booking::firstOrFail();

        $this->assertTrue($b->has_estimate);
        $this->assertSame(10, $b->total_cups);
        $this->assertSame(2000, $b->estimated_total);
        $this->assertSame(0, $b->discount_percent);
        $this->assertSame(600, $b->advance_amount); // 30% = 600, already a multiple of 100
        $this->assertSame(30, $b->advance_percent);
        $this->assertFalse($b->advance_received);
        $this->assertSame(BookingStatus::Pending, $b->status);
    }

    public function test_the_minimum_cups_setting_applies_only_when_drinks_are_chosen(): void
    {
        $this->settingsSave(['min_cups' => 25]);
        $this->book($this->drinks(24))->assertSessionHasErrors('drinks');
        $this->book($this->drinks(25))->assertSessionHasNoErrors();
        $this->book()->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_the_form_shows_the_optional_step_and_the_editable_estimate_note(): void
    {
        $this->get('/book-now')->assertOk()
            ->assertSee('4. Price estimate (optional)')
            ->assertSee('Estimate only. Final quantity and price are agreed after we talk.')
            ->assertDontSee('Not sure yet?')->assertDontSee('Estimated price.')
            ;

        $this->settingsSave(['estimate_note' => 'My own estimate note.']);
        $this->get('/book-now')->assertSee('My own estimate note.')->assertDontSee('Guest numbers at events can be higher');
    }

    // ---------------- 4. advance ----------------

    public function test_advance_math_percent_rounding_minimum_and_cap(): void
    {
        $s = fn () => tap(app(SettingsService::class), fn () => null);
        $fresh = function () { app()->forgetInstance(SettingsService::class); return app(SettingsService::class); };

        $this->assertSame(['amount' => 1100, 'percent' => 30, 'remaining' => 2400], $fresh()->advanceFor(3500)); // 1050 rounded UP to 1100

        $this->settingsSave(['advance_round' => '0']);
        $this->assertSame(1050, $fresh()->advanceFor(3500)['amount']);

        $this->settingsSave(['advance_round' => '1', 'advance_percent' => 50]);
        $this->assertSame(['amount' => 1800, 'percent' => 50, 'remaining' => 1700], $fresh()->advanceFor(3500)); // 1750 -> 1800

        $this->settingsSave(['advance_percent' => 10]); // below the minimum: never lower than 30
        $this->assertSame(30, $fresh()->advancePercent());
        $this->settingsSave(['advance_percent' => 500]); // above the maximum
        $this->assertSame(100, $fresh()->advancePercent());
        $this->assertSame(150, $fresh()->advanceFor(150)['amount'], 'never more than the total');
    }

    public function test_the_advance_is_stored_from_the_server_setting(): void
    {
        $this->settingsSave(['advance_percent' => 50]);
        $this->book($this->drinks(17)); // 3400 -> 50% = 1700
        $b = Booking::firstOrFail();
        $this->assertSame(3400, $b->estimated_total);
        $this->assertSame(1700, $b->advance_amount);
        $this->assertSame(50, $b->advance_percent);
        $this->assertSame(1700, $b->advanceRemaining());
    }

    public function test_the_settings_form_refuses_an_advance_below_30_percent(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(Settings::class)->fillForm(['advance_percent' => 20])->call('save')->assertHasFormErrors(['advance_percent']);
        Livewire::test(Settings::class)->fillForm(['advance_percent' => 101])->call('save')->assertHasFormErrors(['advance_percent']);
        Livewire::test(Settings::class)->fillForm(['advance_percent' => 40, 'refund_days' => 10])->call('save')->assertHasNoFormErrors();
        $this->assertSame('40', Setting::where('key', 'advance_percent')->value('value'));
    }

    // ---------------- success page ----------------

    public function test_success_page_with_estimate_shows_advance_accounts_receipt_button_and_refund(): void
    {
        $this->book($this->drinks(15)); // 3000 -> 900
        $b = Booking::firstOrFail();
        $html = $this->get(URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertOk()->getContent();

        foreach (['Your request is received. To reserve your date, please pay the advance below and send us the receipt on WhatsApp.', 'Estimated total', 'Rs. 3,000', 'Advance to pay', 'Rs. 900', 'Remaining', 'Rs. 2,100',
            'The advance is 30% of the estimated total. If the final price changes, we will adjust it with you on WhatsApp.', 'How to pay',
            'Test Bank', 'TEST-ACC-111', 'Copy number', 'PKTEST0000', 'Tap to enlarge', 'Send payment receipt on WhatsApp', 'Send details on WhatsApp',
            'If you cancel at least 7 days before the event, the advance is refunded. Later cancellations are not refunded.'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('HIDDEN-999', $html, 'hidden accounts are not shown');
        $this->assertStringNotContainsString('Final price is confirmed with you on WhatsApp', $html);
        $this->assertStringNotContainsString('not confirmed until we reply', $html);

        preg_match('/href="(https:\/\/wa\.me\/923018160621\?text=Hi%20AA%20Events%21%20I%20have%20paid[^"]+)"/', $html, $m);
        $this->assertNotEmpty($m, 'receipt button');
        $text = urldecode(html_entity_decode($m[1]));
        foreach ([$b->reference, 'Sara Khan', 'Rs. 900', 'I have paid, receipt attached'] as $needle) {
            $this->assertStringContainsString($needle, $text);
        }
    }

    public function test_success_page_for_an_enquiry_has_no_advance_and_no_accounts(): void
    {
        $this->book();
        $b = Booking::firstOrFail();
        $html = $this->get(URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertOk()->getContent();

        $this->assertStringContainsString('We will contact you on WhatsApp or by phone to plan your drinks and share the price and advance details.', $html);
        foreach (['Advance to pay', 'How to pay', 'TEST-ACC-111', 'Send payment receipt', 'Estimated total', 'Refunds:'] as $no) {
            $this->assertStringNotContainsString($no, $html);
        }

        preg_match('/href="(https:\/\/wa\.me\/923018160621\?text=[^"]+)"/', $html, $m);
        $text = urldecode(html_entity_decode($m[1]));
        foreach (['Area: DHA, Lahore', 'Guests: 150', 'No drinks chosen yet, please contact me.', $b->reference] as $needle) {
            $this->assertStringContainsString($needle, $text);
        }
        $this->assertStringNotContainsString('Estimated total', $text);
    }

    public function test_the_refund_days_come_from_settings_on_the_page_in_emails_and_in_the_terms(): void
    {
        $this->settingsSave(['refund_days' => 14]);
        $this->book($this->drinks(12));
        $b = Booking::firstOrFail();
        $line = 'If you cancel at least 14 days before the event, the advance is refunded.';

        $this->get(URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertSee($line);
        $this->get('/terms')->assertSee($line);
        $this->assertStringContainsString($line, (new BookingReceivedMail($b))->render());
        $this->assertStringContainsString($line, (new BookingPaymentDetailsMail($b))->render());

        $this->settingsSave(['refund_text' => 'Refunds are possible up to {days} days before.']);
        $this->get('/terms')->assertSee('Refunds are possible up to 14 days before.');
    }

    // ---------------- 6. emails ----------------

    public function test_received_email_with_estimate_has_times_advance_accounts_qr_and_refund(): void
    {
        $this->book($this->drinks(15));
        $b = Booking::firstOrFail();
        Mail::assertQueued(BookingReceivedMail::class, fn ($m) => $m->hasTo('sara@example.com'));
        $html = (new BookingReceivedMail($b))->render();

        foreach (['Estimated total', 'Rs. 3,000', 'Advance to reserve your date', 'Rs. 900', 'Rs. 2,100', 'How to pay', 'Test Bank', 'TEST-ACC-111', 'Refunds:',
            'SEND PAYMENT RECEIPT ON WHATSAPP', 'CONFIRM MY BOOKING REQUEST', 'We will message you on WhatsApp to confirm your date and final price.'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertMatchesRegularExpression('#<img src="https?://[^"]+/storage/payments/qr\.png"#', $html, 'QR is an absolute URL');
        $this->assertStringNotContainsString('HIDDEN-999', $html);
        $this->assertStringNotContainsString('Estimated price.', $html);
    }

    public function test_received_email_for_an_enquiry_has_summary_only(): void
    {
        $this->book();
        $b = Booking::firstOrFail();
        $html = (new BookingReceivedMail($b))->render();

        foreach (['DHA', '150 guests', 'Rose Marquee', 'We will contact you soon to plan the drinks and share the price.', 'CHAT ON WHATSAPP', 'CONFIRM MY BOOKING REQUEST'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        foreach (['TEST-ACC-111', 'How to pay', 'Estimated total', '>Drink<', 'Advance to reserve', 'Refunds:'] as $no) {
            $this->assertStringNotContainsString($no, $html);
        }
    }

    public function test_admin_alert_labels_the_enquiry_and_the_estimate(): void
    {
        $this->book();
        Mail::assertQueued(BookingAdminAlertMail::class, fn ($m) => str_contains($m->envelope()->subject, 'ENQUIRY: no drinks chosen'));
        $this->assertStringContainsString('ENQUIRY: no drinks chosen', (new BookingAdminAlertMail(Booking::first()))->render());

        $this->book($this->drinks(15));
        $b = Booking::where('has_estimate', true)->first();
        Mail::assertQueued(BookingAdminAlertMail::class, fn ($m) => str_contains($m->envelope()->subject, 'With estimate: Rs. 3,000'));
        $html = (new BookingAdminAlertMail($b))->render();
        foreach (['With estimate: Rs. 3,000', 'Advance requested', 'Rs. 900', 'Remaining: Rs. 2,100'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
    }

    public function test_confirmed_email_has_no_time_and_still_has_no_estimate_paragraph(): void
    {
        $this->book($this->drinks(12));
        $html = (new BookingStatusMail(Booking::first(), BookingStatus::Confirmed))->render();
        $this->assertStringNotContainsString("PM to", $html);
        $this->assertStringNotContainsString('Estimated price.', $html);
    }

    // ---------------- 5. payment accounts & checks ----------------

    public function test_payment_accounts_can_be_added_hidden_and_reordered_and_staff_cannot_delete(): void
    {
        $owner = User::factory()->superAdmin()->create();
        $staff = User::factory()->create();

        $this->actingAs($staff);
        $a = PaymentAccount::where('bank_name', 'Test Bank')->first();
        Livewire::test(ManagePaymentAccounts::class)
            ->callAction('create', ['type' => 'easypaisa', 'bank_name' => 'Easypaisa', 'account_title' => 'Real Title', 'account_number' => '0300-1112223', 'is_active' => true])->assertHasNoActionErrors()
            ->callTableAction('edit', $a, ['type' => 'bank', 'bank_name' => 'Test Bank 2', 'account_title' => 'Test Title', 'account_number' => 'TEST-ACC-111'])->assertHasNoTableActionErrors();
        $this->assertSame('Test Bank 2', $a->fresh()->bank_name);
        $this->assertSame(3, PaymentAccount::count());
        $this->assertTrue($staff->can('update', $a));
        $this->assertFalse($staff->can('delete', $a));
        $this->assertTrue($owner->can('delete', $a));
        $this->assertFalse(Settings::canAccess() && $staff->isSuperAdmin(), 'staff cannot open Settings');

        $this->actingAs($staff);
        $this->assertFalse(Settings::canAccess());

        $new = PaymentAccount::where('bank_name', 'Easypaisa')->first();
        $this->assertGreaterThan($a->sort_order, $new->sort_order, 'new accounts go last');
        $this->assertSame(['Test Bank 2', 'Easypaisa'], PaymentAccount::active()->pluck('bank_name')->all());
    }

    public function test_the_seeder_adds_dummy_accounts_only_when_there_are_none_and_the_check_warns(): void
    {
        $this->artisan('aa:check')->expectsOutputToContain('Payment accounts are set up')->run();

        PaymentAccount::query()->delete();
        $this->seed(PaymentAccountSeeder::class);
        $this->assertSame(2, PaymentAccount::count());
        $this->assertSame(2, PaymentAccount::where('account_title', 'like', 'DUMMY%')->count());
        $this->seed(PaymentAccountSeeder::class);
        $this->assertSame(2, PaymentAccount::count(), 'never doubled or overwritten');

        $out = \Illuminate\Support\Facades\Artisan::call('aa:check') >= 0 ? \Illuminate\Support\Facades\Artisan::output() : '';
        $this->assertStringContainsString('still say DUMMY', $out);

        PaymentAccount::query()->delete();
        \Illuminate\Support\Facades\Artisan::call('aa:check');
        $this->assertStringContainsString('No payment accounts', \Illuminate\Support\Facades\Artisan::output());

        PaymentAccount::create(['type' => 'bank', 'bank_name' => 'B', 'account_title' => 'Real', 'account_number' => '1']);
        \Illuminate\Support\Facades\Artisan::call('aa:check');
        $this->assertStringNotContainsString('still say DUMMY', \Illuminate\Support\Facades\Artisan::output());
    }

    // ---------------- enquiry action in admin ----------------

    public function test_staff_can_add_drinks_to_an_enquiry_and_email_payment_details(): void
    {
        $this->book();
        $b = Booking::firstOrFail();
        $this->actingAs(User::factory()->create()); // staff

        $page = Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()]);
        $page->assertActionVisible('setPrice')->assertActionHidden('emailPayment');
        $page->callAction('setPrice', ['drinks' => [['menu_item_id' => $this->chai->id, 'quantity' => 20]], 'custom_total' => null])->assertNotified();

        $b->refresh();
        $this->assertTrue($b->has_estimate);
        $this->assertSame(20, $b->total_cups);
        $this->assertSame(4000, $b->estimated_total);
        $this->assertSame(1200, $b->advance_amount);
        $this->assertSame(30, $b->advance_percent);
        $this->assertSame(1, $b->items()->count());
        $this->assertSame(BookingStatus::Pending, $b->status, 'status is never changed automatically');

        $page = Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()]);
        $page->assertActionHidden('setPrice')->assertActionVisible('emailPayment');
        $page->callAction('emailPayment')->assertNotified();
        Mail::assertQueued(BookingPaymentDetailsMail::class, fn ($m) => $m->hasTo('sara@example.com'));

        $html = (new BookingPaymentDetailsMail($b))->render();
        foreach (['Rs. 4,000', 'Rs. 1,200', 'TEST-ACC-111', 'Refunds:'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
    }

    public function test_a_custom_total_can_be_used_and_nothing_at_all_is_refused(): void
    {
        $this->book();
        $b = Booking::firstOrFail();
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->callAction('setPrice', ['drinks' => [], 'custom_total' => null]);
        $this->assertFalse($b->fresh()->has_estimate);

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->callAction('setPrice', ['drinks' => [], 'custom_total' => 25050]);
        $b->refresh();
        $this->assertSame(25050, $b->estimated_total);
        $this->assertSame(7600, $b->advance_amount); // 30% = 7515 -> rounded up to 7600
        $this->assertTrue($b->has_estimate);
    }

    // ---------------- 7. lists, filters, stats, exports, old bookings ----------------

    public function test_badges_filters_stat_and_advance_received_toggle(): void
    {
        $this->book();
        $this->book($this->drinks(15));
        $enq = Booking::where('has_estimate', false)->first();
        $est = Booking::where('has_estimate', true)->first();
        $owner = User::factory()->superAdmin()->create();
        $this->actingAs($owner);

        Livewire::test(ListBookings::class)
            ->assertTableColumnFormattedStateSet('has_estimate', 'Enquiry', record: $enq)
            ->assertTableColumnFormattedStateSet('has_estimate', 'With estimate', record: $est)
            ->assertTableColumnFormattedStateSet('estimated_total', '-', record: $enq)
            ->filterTable('has_estimate', false)->assertCanSeeTableRecords([$enq])->assertCanNotSeeTableRecords([$est])
            ->filterTable('has_estimate', true)->assertCanSeeTableRecords([$est])->assertCanNotSeeTableRecords([$enq]);

        $est->update(['advance_received' => true, 'advance_received_at' => today(), 'advance_note' => 'JazzCash']);
        $this->assertSame(BookingStatus::Pending, $est->fresh()->status, 'receiving the advance never changes the status');
        Livewire::test(ListBookings::class)
            ->filterTable('advance_received', true)->assertCanSeeTableRecords([$est])->assertCanNotSeeTableRecords([$enq]);

        Livewire::test(ViewBooking::class, ['record' => $est->getRouteKey()])->assertSee('Advance requested')->assertSee('Rs. 900')->assertSee('JazzCash');
        Livewire::test(ViewBooking::class, ['record' => $enq->getRouteKey()])->assertSee('ENQUIRY: no drinks were chosen')->assertSee('Not set yet');

        $stats = new \App\Filament\Widgets\BookingStats;
        $labels = collect((fn () => $this->getStats())->call($stats))->map(fn ($s) => $s->getLabel() ?? null)->all();
        $this->assertContains('Enquiries to call', $labels);
    }

    public function test_the_export_leaves_enquiry_prices_blank_and_includes_times_and_advance(): void
    {
        $this->book();
        $this->book($this->drinks(15));
        $this->actingAs(User::factory()->superAdmin()->create());

        $page = Livewire::test(ListBookings::class);
        $page->callAction('download')->assertFileDownloaded();

        ob_start();
        $page->instance()->downloadCsv()->sendContent();
        $csv = ob_get_clean();
        $rows = array_map('str_getcsv', array_filter(explode("\n", ltrim($csv, "\xEF\xBB\xBF"))));
        $head = array_shift($rows);
        $col = fn (array $r, string $name) => $r[array_search($name, $head, true)];
        $enq = collect($rows)->first(fn ($r) => $col($r, 'Type') === 'Enquiry');
        $est = collect($rows)->first(fn ($r) => $col($r, 'Type') === 'With estimate');

        $this->assertSame('', $col($enq, 'Estimated total (Rs.)'), 'blank, not 0');
        $this->assertSame('', $col($enq, 'Cups'));
        $this->assertSame('', $col($enq, 'Advance requested (Rs.)'));
        $this->assertSame('3000', $col($est, 'Estimated total (Rs.)'));
        $this->assertSame('900', $col($est, 'Advance requested (Rs.)'));
        $this->assertSame('No', $col($est, 'Advance received'));
    }

    public function test_old_bookings_without_times_or_advance_still_render_everywhere(): void
    {
        $old = Booking::create([
            'reference' => 'AAE-2026-0777', 'idempotency_token' => 'old1', 'name' => 'Old Customer', 'phone' => '03011234567', 'email' => 'old@example.com',
            'event_date' => now()->addDays(9), 'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'Old Hall', 'guests' => 80, 'total_cups' => 20,
            'discount_percent' => 0, 'estimated_total' => 4000, 'has_estimate' => true, 'status' => BookingStatus::Pending,
        ]);
        $old->items()->create(['menu_item_id' => $this->chai->id, 'item_name' => 'Karak Chai', 'quantity' => 20, 'unit_price' => 200]);

        $html = $this->get(URL::signedRoute('booking.success', ['booking' => $old->reference]))->assertOk()->getContent();
        $this->assertStringContainsString('Rs. 4,000', $html);
        $this->assertStringNotContainsString('Advance to pay', $html);
        $this->assertStringContainsString('Karak Chai', (new BookingReceivedMail($old))->render());
        $this->assertStringContainsString('Your booking is confirmed', (new BookingStatusMail($old, BookingStatus::Confirmed))->render());

        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(ViewBooking::class, ['record' => $old->getRouteKey()])->assertSee('Old Customer');
        Livewire::test(ListBookings::class)->assertCanSeeTableRecords([$old]);
        Livewire::test(\App\Filament\Pages\Calendar::class)->set('month', $old->event_date->format('Y-m'))->assertSee('Old Customer');
        $this->get(URL::signedRoute('booking.confirm', ['reference' => $old->reference]))->assertOk();
    }

    public function test_unedited_wording_migration_texts_are_left_alone_when_edited(): void
    {
        // The data migration only replaces text that is still exactly the original sample.
        $this->seed(\Database\Seeders\PageSeeder::class);
        $about = \App\Models\Page::where('slug', 'about')->first();
        $about->update(['content' => '<p>My own story: we serve Lahore only, said me.</p>']);
        (include base_path('database/migrations/2026_12_04_000011_all_of_lahore_wording.php'))->up();
        $this->assertSame('<p>My own story: we serve Lahore only, said me.</p>', $about->fresh()->content);
    }
}
