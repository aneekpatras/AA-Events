<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Filament\Resources\QuickEnquiries\Pages\ManageQuickEnquiries;
use App\Mail\QuickEnquiryAdminMail;
use App\Mail\QuickEnquiryThanksMail;
use App\Models\Booking;
use App\Models\QuickEnquiry;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class QuickEnquiryAndCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['aa.notify_email' => 'owner@example.com', 'aa.turnstile.secret' => null, 'aa.turnstile.site_key' => null]);
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
    }

    private function book(array $o = [])
    {
        static $n = 0;
        Cache::store('array')->flush();

        return $this->from('/book-now')->post('/book-now', array_merge([
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(5)->toDateString(), 'event_type' => 'mehndi',
            'area' => 'DHA', 'venue' => 'Rose Marquee', 'guests' => 150, 'idempotency_token' => 'qc-'.(++$n),
        ], $o));
    }

    private function quick(array $o = [], bool $reset = true)
    {
        $reset && Cache::store('array')->flush();

        return $this->postJson('/quick-enquiry', array_merge(['name' => 'Ali Raza', 'phone' => '0300-1234567'], $o));
    }

    // ---------------- A: booking cleanup ----------------

    public function test_booking_works_without_times_and_checkbox_and_form_no_longer_shows_them(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $b = Booking::first();
        $this->assertNotNull($b);
        $this->assertNull($b->event_start_time);

        $html = $this->get('/book-now')->assertOk()->getContent();
        foreach (['event_start_time', 'event_end_time', 'Start time', 'End time', 'in_lahore', 'My venue is'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
        $this->assertStringContainsString('We serve all of Lahore', $html);
    }

    public function test_area_other_needs_text_and_is_saved_and_step_order_is_notes_then_estimate(): void
    {
        $this->book(['area' => '__other'])->assertSessionHasErrors('area_other');
        $this->book(['area' => '__other', 'area_other' => ' Thokar Niaz Baig '])->assertSessionHasNoErrors();
        $this->assertSame('Thokar Niaz Baig', Booking::first()->area);
        $this->book(['area' => 'Gulberg', 'area_other' => 'ignored'])->assertSessionHasNoErrors();
        $this->assertSame('Gulberg', Booking::latest('id')->first()->area);

        $html = $this->get('/book-now')->getContent();
        $this->assertStringContainsString('Which area?', $html);
        $this->assertGreaterThan(strpos($html, '>Ferozepur Road<'), strpos($html, 'value="__other"'), '"Other" is the last area option');
        $this->assertLessThan(strpos($html, '4. Price estimate (optional)'), strpos($html, '3. Anything else?'));

        // visible again after a validation error
        $this->followingRedirects()->book(['area' => '__other'])->assertSee('Please type the area of Lahore.');
    }

    public function test_old_bookings_with_times_still_render_without_showing_times(): void
    {
        $old = Booking::create([
            'reference' => 'AAE-2026-0555', 'idempotency_token' => 'old-t', 'name' => 'Old Timer', 'phone' => '03011234567', 'email' => 'o@example.com',
            'event_date' => now()->addDays(9), 'event_start_time' => '18:00', 'event_end_time' => '22:00', 'event_type' => 'wedding', 'area' => 'DHA',
            'venue' => 'Hall', 'guests' => 80, 'total_cups' => 0, 'discount_percent' => 0, 'has_estimate' => false, 'status' => 'pending',
        ]);
        $html = $this->get(URL::signedRoute('booking.success', ['booking' => $old->reference]))->assertOk()->getContent();
        $this->assertStringNotContainsString('6:00 PM', $html);
        $this->assertStringNotContainsString('Time</dt>', $html);
        $this->assertStringNotContainsString('6:00 PM', (new \App\Mail\BookingReceivedMail($old))->render());

        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(\App\Filament\Resources\Bookings\Pages\ListBookings::class)->assertCanSeeTableRecords([$old]);
        Livewire::test(\App\Filament\Pages\Calendar::class)->set('month', $old->event_date->format('Y-m'))->assertSee('Old Timer')->assertDontSee('6:00 PM');

        ob_start();
        Livewire::test(\App\Filament\Resources\Bookings\Pages\ListBookings::class)->instance()->downloadCsv()->sendContent();
        $csv = ob_get_clean();
        $this->assertStringNotContainsString('Start time', $csv);
        $this->assertStringNotContainsString('18:00', $csv);
    }

    public function test_faq_rows_have_horizontal_padding(): void
    {
        $this->get('/')->assertOk()->assertSee('border-y border-gold/30 px-5 sm:px-6', false);
    }

    // ---------------- B: quick enquiry ----------------

    public function test_validation_and_saved_record(): void
    {
        $this->quick(['name' => '', 'phone' => ''])->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
        $this->quick(['phone' => '12345'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->quick(['email' => 'nope'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->quick(['event_type' => 'party'])->assertStatus(422)->assertJsonValidationErrors('event_type');
        $this->quick(['event_type_other' => str_repeat('a', 81)])->assertStatus(422)->assertJsonValidationErrors('event_type_other');

        $this->quick(['name' => "Ali\x00 Raza\x07", 'phone' => '+92 300 1234567', 'event_type' => 'other', 'event_type_other' => 'Iftar', 'page_url' => 'https://x.test/menu'])
            ->assertOk()->assertJson(['ok' => true]);
        $q = QuickEnquiry::first();
        $this->assertSame('Ali Raza', $q->name);
        $this->assertSame('03001234567', $q->phone);
        $this->assertSame('Iftar', $q->event_type_other);
        $this->assertSame('new', $q->status);
        $this->assertSame('https://x.test/menu', $q->page_url);
    }

    public function test_honeypot_fakes_success_and_saves_nothing(): void
    {
        $this->quick(['website' => 'http://spam'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(0, QuickEnquiry::count());
        Mail::assertNothingQueued();
    }

    public function test_rate_limit_is_three_per_minute(): void
    {
        foreach (range(1, 3) as $i) {
            $this->quick([], false)->assertOk();
        }
        $this->quick([], false)->assertStatus(429);
        $this->assertSame(3, QuickEnquiry::count());
    }

    public function test_emails_go_to_owner_with_reply_to_and_thank_you_only_with_an_email(): void
    {
        $this->quick()->assertOk();
        Mail::assertQueued(QuickEnquiryAdminMail::class, fn ($m) => $m->hasTo('owner@example.com') && ! $m->hasReplyTo('ali@example.com'));
        Mail::assertNotQueued(QuickEnquiryThanksMail::class);

        $this->quick(['email' => 'ali@example.com'])->assertOk();
        Mail::assertQueued(QuickEnquiryAdminMail::class, fn ($m) => $m->hasReplyTo('ali@example.com'));
        Mail::assertQueued(QuickEnquiryThanksMail::class, fn ($m) => $m->hasTo('ali@example.com'));

        $admin = (new QuickEnquiryAdminMail(QuickEnquiry::first()))->render();
        $this->assertStringContainsString('New quick enquiry', $admin);
        $this->assertStringContainsString('wa.me/923001234567', $admin);
        $this->assertStringContainsString('tel:03001234567', $admin);
        $thanks = (new QuickEnquiryThanksMail(QuickEnquiry::first()))->render();
        $this->assertStringNotContainsString('Rs.', $thanks);
    }

    public function test_popup_settings_are_in_the_html_and_pages_are_excluded(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('aria-haspopup="dialog"', false)->assertSee('role="dialog"', false)->getContent();
        $this->assertStringContainsString('\u0022delay\u0022:12', $html);
        $this->assertStringContainsString('\u0022auto\u0022:true', $html);
        $this->assertStringContainsString('\u0022sound\u0022:true', $html);

        $this->get('/book-now')->assertDontSee('aria-haspopup="dialog"', false);
        $this->get('/contact')->assertSee('aria-haspopup="dialog"', false)->assertSee('\u0022auto\u0022:false', false);
        $this->get('/nope-nothing-here')->assertNotFound()->assertSee('\u0022auto\u0022:false', false);

        $b = Booking::create([
            'reference' => 'AAE-2026-0556', 'idempotency_token' => 'x1', 'name' => 'X', 'phone' => '03011234567', 'email' => 'x@example.com',
            'event_date' => now()->addDays(9), 'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'Hall', 'guests' => 8, 'total_cups' => 0,
            'discount_percent' => 0, 'has_estimate' => false, 'status' => 'pending',
        ]);
        $this->get(URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertOk()->assertDontSee('aria-haspopup="dialog"', false);
    }

    public function test_owner_settings_change_the_popup(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $component = Livewire::test(Settings::class);
        $component->set('data.qe_auto', false)->set('data.qe_sound', false)->set('data.qe_delay', 20)->set('data.qe_title', 'Call me back')->call('save')->assertHasNoErrors();
        $html = $this->get('/menu')->getContent();
        $this->assertStringContainsString('\u0022delay\u0022:20', $html);
        $this->assertStringContainsString('\u0022auto\u0022:false', $html);
        $this->assertStringContainsString('\u0022sound\u0022:false', $html);
        $this->assertStringContainsString('Call me back', $html);

        Livewire::test(Settings::class)->set('data.qe_delay', 3)->call('save')->assertHasErrors(['data.qe_delay']);
        Livewire::test(Settings::class)->set('data.qe_delay', 61)->call('save')->assertHasErrors(['data.qe_delay']);

        Livewire::test(Settings::class)->set('data.qe_button', false)->call('save');
        $this->get('/menu')->assertDontSee('aria-haspopup="dialog"', false);
    }

    public function test_admin_list_mark_contacted_permissions_and_export(): void
    {
        $a = QuickEnquiry::create(['name' => 'Ali Raza', 'phone' => '03001234567', 'status' => 'new']);
        $b = QuickEnquiry::create(['name' => '=cmd Bob', 'phone' => '03111234567', 'status' => 'contacted', 'notes' => 'called']);

        $this->actingAs(User::factory()->create(['role' => 'staff']));
        Livewire::test(ManageQuickEnquiries::class)
            ->assertCanSeeTableRecords([$a, $b])
            ->searchTable('Ali')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->searchTable('')
            ->filterTable('status', 'new')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->filterTable('status', null)
            ->callTableAction('contacted', $a)
            ->callTableAction('notes', $a, ['notes' => 'rang twice'])
            ->assertTableActionHidden('delete', $a);
        $this->assertSame('contacted', $a->fresh()->status);
        $this->assertSame('rang twice', $a->fresh()->notes);

        ob_start();
        Livewire::test(ManageQuickEnquiries::class)->instance()->downloadCsv()->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Ali Raza', $csv);
        $this->assertStringContainsString("'=cmd Bob", $csv);

        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(ManageQuickEnquiries::class)->callTableAction('delete', $b);
        $this->assertNull(QuickEnquiry::find($b->id));
    }

    public function test_dashboard_stat_counts_new_enquiries(): void
    {
        QuickEnquiry::create(['name' => 'Ali Raza', 'phone' => '03001234567']);
        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(\App\Filament\Widgets\BookingStats::class)->assertSee('New quick enquiries');
    }

    public function test_form_has_a_no_javascript_post_fallback(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<form[^>]*method="post"[^>]*action="[^"]*/quick-enquiry"#', $html);
        foreach (['name="name"', 'name="phone"', 'name="email"', 'name="event_type"', 'name="website"', 'name="_token"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }

    public function test_plain_non_ajax_submit_saves_and_redirects_back_with_a_flash(): void
    {
        $this->from('/about')->post('/quick-enquiry', ['name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => '', 'event_type' => '', 'website' => ''])
            ->assertRedirect('/about')->assertSessionHas('qe_success');
        $this->assertDatabaseHas('quick_enquiries', ['name' => 'Sara Khan']);
        Mail::assertQueued(QuickEnquiryAdminMail::class);
        Mail::assertNotQueued(QuickEnquiryThanksMail::class);
    }

    public function test_plain_non_ajax_submit_with_errors_redirects_back_with_old_input(): void
    {
        $this->from('/about')->post('/quick-enquiry', ['name' => 'Sara Khan', 'phone' => ''])
            ->assertRedirect('/about')->assertSessionHasErrors('phone')->assertSessionHasInput('name', 'Sara Khan');
        $this->assertDatabaseCount('quick_enquiries', 0);
    }

    public function test_ajax_submit_still_returns_json(): void
    {
        $this->postJson('/quick-enquiry', ['name' => 'Sara Khan', 'phone' => '0301-1234567'])->assertOk()->assertJson(['ok' => true]);
    }
}
