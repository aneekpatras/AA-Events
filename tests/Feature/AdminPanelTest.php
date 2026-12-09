<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Filament\Pages\Calendar;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Filament\Resources\DiscountTiers\Pages\ManageDiscountTiers;
use App\Filament\Resources\Faqs\Pages\ManageFaqs;
use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Widgets\BookingStats;
use App\Filament\Widgets\EventsByMonthChart;
use App\Filament\Widgets\PendingBookings;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Mail\BookingStatusMail;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageService;
use App\Services\SettingsService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class]);
        $this->owner = User::factory()->superAdmin()->create();
        $this->staff = User::factory()->create(); // role = staff
    }

    private function booking(array $o = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create(array_merge([
            'reference' => 'AAE-2026-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'name' => 'Sara Khan', 'phone' => '03011234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(10), 'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'Rose Marquee', 'guests' => 100,
            'total_cups' => 20, 'estimated_total' => 6000, 'status' => BookingStatus::Pending,
        ], $o));
    }

    /** Request as a logged-in admin who has passed the 2-step check. */
    private function asAdmin(User $user)
    {
        return $this->actingAs($user)->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    // ---------------- pages load ----------------

    public static function adminUrls(): array
    {
        return array_map(fn ($u) => [$u], ['', '/bookings', '/calendar', '/menu-items', '/menu-categories', '/discount-tiers', '/gallery-images', '/testimonials', '/faqs', '/contact-messages', '/pages']);
    }

    #[DataProvider('adminUrls')]
    public function test_every_admin_screen_loads_for_the_owner_and_for_staff(string $url): void
    {
        $this->booking();
        $this->asAdmin($this->owner)->get('/control-panel'.$url)->assertOk();
        $this->asAdmin($this->staff)->get('/control-panel'.$url)->assertOk();
    }

    public function test_owner_only_screens(): void
    {
        $this->asAdmin($this->owner)->get('/control-panel/settings')->assertOk()->assertSee('Save settings');
        $this->asAdmin($this->owner)->get('/control-panel/users')->assertOk();
        $this->asAdmin($this->staff)->get('/control-panel/settings')->assertForbidden();
        $this->asAdmin($this->staff)->get('/control-panel/users')->assertForbidden();
    }

    public function test_staff_do_not_see_settings_or_staff_links_in_the_menu(): void
    {
        $this->asAdmin($this->staff)->get('/control-panel/bookings')->assertOk()->assertDontSee('Website settings')->assertDontSee('Staff &amp; admins', false);
    }

    public function test_the_owner_sees_settings_and_staff_links_in_the_menu(): void
    {
        $this->asAdmin($this->owner)->get('/control-panel/bookings')->assertOk()->assertSee('Website settings')->assertSee('Staff &amp; admins', false);
    }

    public function test_the_two_step_check_still_guards_every_admin_screen(): void
    {
        $this->actingAs($this->owner)->get('/control-panel/bookings')->assertRedirect(route('two-factor.challenge'));
        $this->actingAs($this->owner)->get('/control-panel')->assertRedirect(route('two-factor.challenge'));
    }

    // ---------------- roles & policies ----------------

    public function test_staff_can_add_and_edit_but_never_delete(): void
    {
        $b = $this->booking();
        foreach ([$b, Faq::first(), MenuItem::first(), ContactMessage::create(['name' => 'a', 'email' => 'a@b.co', 'message' => 'hello there friend'])] as $model) {
            $this->assertTrue($this->staff->can('update', $model), 'staff can edit '.class_basename($model));
            $this->assertFalse($this->staff->can('delete', $model), 'staff cannot delete '.class_basename($model));
            $this->assertTrue($this->owner->can('delete', $model));
        }
        $this->assertTrue($this->staff->can('create', MenuItem::class));
        $this->assertFalse($this->staff->can('deleteAny', Booking::class));
        $this->assertFalse($this->staff->can('viewAny', User::class));
        $this->assertTrue($this->owner->can('viewAny', User::class));
        $this->assertFalse($this->owner->can('delete', $this->owner), 'nobody can delete their own account');
    }

    public function test_delete_buttons_are_hidden_for_staff_and_shown_for_the_owner(): void
    {
        $faq = Faq::first();

        $this->actingAs($this->staff);
        Livewire::test(ManageFaqs::class)->assertTableActionHidden('delete', $faq)->assertTableActionVisible('edit', $faq);

        $this->actingAs($this->owner);
        Livewire::test(ManageFaqs::class)->assertTableActionVisible('delete', $faq);
    }

    public function test_staff_cannot_call_delete_even_by_force(): void
    {
        $faq = Faq::first();
        $this->actingAs($this->staff);
        try {
            Livewire::test(ManageFaqs::class)->callTableAction('delete', $faq); // hidden for staff: Filament refuses
        } catch (\PHPUnit\Framework\AssertionFailedError) {
        }
        $this->assertModelExists($faq);
    }

    // ---------------- bookings: status changes & emails ----------------

    public function test_confirm_from_the_list_emails_the_customer(): void
    {
        $b = $this->booking();
        $this->actingAs($this->staff); // staff are allowed to change status

        Livewire::test(ListBookings::class)->callTableAction('confirm', $b)->assertNotified();

        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        Mail::assertQueued(BookingStatusMail::class, fn ($m) => $m->status === BookingStatus::Confirmed && $m->hasTo('sara@example.com'));
    }

    public function test_cancel_emails_the_customer_and_complete_does_not(): void
    {
        $this->actingAs($this->owner);
        $a = $this->booking();
        Livewire::test(ListBookings::class)->callTableAction('cancel', $a);
        $this->assertSame(BookingStatus::Cancelled, $a->fresh()->status);
        Mail::assertQueued(BookingStatusMail::class, fn ($m) => $m->status === BookingStatus::Cancelled);

        $c = $this->booking(['status' => BookingStatus::Confirmed]);
        Livewire::test(ListBookings::class)->callTableAction('complete', $c);
        $this->assertSame(BookingStatus::Completed, $c->fresh()->status);
        Mail::assertQueued(BookingStatusMail::class, 1); // still just the cancellation
    }

    public function test_status_buttons_only_show_when_they_make_sense(): void
    {
        $pending = $this->booking();
        $confirmed = $this->booking(['status' => BookingStatus::Confirmed]);
        $cancelled = $this->booking(['status' => BookingStatus::Cancelled]);
        $this->actingAs($this->owner);

        Livewire::test(ListBookings::class)
            ->assertTableActionVisible('confirm', $pending)->assertTableActionHidden('confirm', $confirmed)
            ->assertTableActionVisible('complete', $confirmed)->assertTableActionHidden('complete', $pending)
            ->assertTableActionHidden('cancel', $cancelled);
    }

    public function test_status_change_from_the_booking_page_and_edit_form_also_emails(): void
    {
        $this->actingAs($this->owner);
        $b = $this->booking();
        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->callAction('confirm');
        Mail::assertQueued(BookingStatusMail::class, 1);

        $b2 = $this->booking();
        Livewire::test(\App\Filament\Resources\Bookings\Pages\EditBooking::class, ['record' => $b2->getRouteKey()])
            ->fillForm(['status' => 'cancelled', 'internal_notes' => 'Customer called'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Customer called', $b2->fresh()->internal_notes);
        Mail::assertQueued(BookingStatusMail::class, 2);
    }

    public function test_bookings_list_filters_and_search(): void
    {
        $pending = $this->booking(['name' => 'Zainab Ali']);
        $confirmed = $this->booking(['name' => 'Omar Raza', 'status' => BookingStatus::Confirmed, 'event_type' => 'corporate', 'event_date' => now()->addDays(40)]);
        $this->actingAs($this->owner);

        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$pending, $confirmed])
            ->filterTable('status', ['pending'])->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$confirmed])
            ->removeTableFilters()
            ->filterTable('event_type', 'corporate')->assertCanSeeTableRecords([$confirmed])->assertCanNotSeeTableRecords([$pending])
            ->removeTableFilters()
            ->filterTable('event_date', ['from' => now()->addDays(30)->toDateString(), 'until' => null])->assertCanSeeTableRecords([$confirmed])->assertCanNotSeeTableRecords([$pending])
            ->removeTableFilters()
            ->searchTable('Zainab')->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$confirmed])
            ->searchTable($pending->reference)->assertCanSeeTableRecords([$pending]);
    }

    public function test_csv_download_has_the_bookings_and_blocks_formula_injection(): void
    {
        $this->booking(['name' => '=HYPERLINK("http://evil")']);
        $this->actingAs($this->owner);

        $page = new ListBookings;
        $this->assertSame("'=1+1", ListBookings::safeCell('=1+1'));
        $this->assertSame("'@x", ListBookings::safeCell('@x'));
        $this->assertSame('normal', ListBookings::safeCell('normal'));
        $this->assertSame(5, ListBookings::safeCell(5));

        Livewire::test(ListBookings::class)->callAction('download')->assertFileDownloaded();
    }

    public function test_whatsapp_button_links_to_the_customer(): void
    {
        $b = $this->booking();
        $this->actingAs($this->owner);
        Livewire::test(ListBookings::class)->assertTableActionHasUrl('whatsapp', 'https://wa.me/923011234567?text='.rawurlencode("Hi Sara Khan, this is AA Events about your booking {$b->reference} on ".$b->event_date->format('d M Y').'.'), $b);
    }

    // ---------------- dashboard ----------------

    public function test_dashboard_widgets_show_pending_bookings_and_numbers(): void
    {
        $b = $this->booking();
        $this->booking(['status' => BookingStatus::Confirmed, 'estimated_total' => 9000, 'event_date' => now()->startOfMonth()->addDays(2)]);
        $this->actingAs($this->owner);

        Livewire::test(BookingStats::class)->assertSee('Waiting for your answer')->assertSee('Events today')->assertSee('Estimated income this month')->assertSee('Rs. 9,000');
        Livewire::test(PendingBookings::class)->assertCanSeeTableRecords([$b]);
        Livewire::test(EventsByMonthChart::class)->assertOk();
    }

    public function test_dashboard_empty_state_is_friendly(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(PendingBookings::class)->assertSee('Nothing is waiting');
    }

    // ---------------- calendar ----------------

    public function test_calendar_shows_bookings_and_lets_anyone_block_but_only_the_owner_unblock(): void
    {
        $b = $this->booking(['event_date' => now()->addDays(3)]);
        $date = now()->addDays(8)->toDateString();
        $this->actingAs($this->staff);

        Livewire::test(Calendar::class)->set('month', now()->addDays(3)->format('Y-m'))->assertSee($b->name)
            ->callAction('blockDate', ['reason' => 'Family event'], ['date' => $date]);
        $this->assertDatabaseHas('blocked_dates', ['reason' => 'Family event']);

        try {
            Livewire::test(Calendar::class)->callAction('unblockDate', arguments: ['date' => $date]);
        } catch (\PHPUnit\Framework\AssertionFailedError) {
        }
        $this->assertDatabaseCount('blocked_dates', 1); // staff cannot unblock

        $this->actingAs($this->owner);
        Livewire::test(Calendar::class)->callAction('unblockDate', arguments: ['date' => $date]);
        $this->assertDatabaseCount('blocked_dates', 0);
    }

    public function test_a_blocked_date_cannot_be_booked_on_the_website(): void
    {
        $date = now()->addDays(8)->toDateString();
        BlockedDate::create(['date' => $date]);
        $this->post('/book-now', ['event_date' => $date])->assertSessionHasErrors('event_date');
    }

    // ---------------- menu, tiers ----------------

    public function test_editing_a_price_updates_the_public_menu(): void
    {
        $item = MenuItem::where('name', 'Cappuccino')->first();
        $this->actingAs($this->staff);

        Livewire::test(ManageMenuItems::class)->callTableAction('edit', $item, ['price' => 350])->assertHasNoTableActionErrors();

        $this->assertSame(350, $item->fresh()->price);
        $this->get('/menu')->assertSee('data-counter="350"', false);
    }

    public function test_new_drinks_are_added_at_the_end_and_can_be_hidden(): void
    {
        $cat = $item = MenuItem::first()->menu_category_id;
        $this->actingAs($this->owner);
        $max = MenuItem::max('sort_order');

        Livewire::test(ManageMenuItems::class)->callAction('create', ['menu_category_id' => $cat, 'name' => 'Iced Latte', 'price' => 320, 'is_active' => true])->assertHasNoActionErrors();
        $new = MenuItem::where('name', 'Iced Latte')->firstOrFail();
        $this->assertSame($max + 1, $new->sort_order);

        $new->update(['is_active' => false]);
        $this->get('/menu')->assertDontSee('Iced Latte');
    }

    public function test_discount_tiers_validate_and_change_booking_prices(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(ManageDiscountTiers::class)->callAction('create', ['min_cups' => 50, 'discount_percent' => 10])->assertHasActionErrors(['min_cups' => 'unique']);
        Livewire::test(ManageDiscountTiers::class)->callAction('create', ['min_cups' => 10, 'discount_percent' => 95])->assertHasActionErrors(['discount_percent']);
        Livewire::test(ManageDiscountTiers::class)->callAction('create', ['min_cups' => 30, 'discount_percent' => 3])->assertHasNoActionErrors();

        $this->assertSame(3, app(\App\Services\PricingService::class)->discountPercentFor(30));
    }

    // ---------------- gallery: upload, convert, delete ----------------

    public function test_image_service_converts_to_webp_resizes_and_removes_the_original(): void
    {
        Storage::fake('public');
        $stored = UploadedFile::fake()->image('big.jpg', 3000, 2000)->store('gallery/incoming', 'public');

        $r = app(ImageService::class)->convert($stored);

        Storage::disk('public')->assertExists([$r['path'], $r['thumb_path']]);
        Storage::disk('public')->assertMissing($stored);
        $this->assertStringEndsWith('.webp', $r['path']);
        $this->assertSame('image/webp', mime_content_type(Storage::disk('public')->path($r['path'])));
        $this->assertSame(1800, $r['width']);
        $this->assertLessThanOrEqual(800, getimagesize(Storage::disk('public')->path($r['thumb_path']))[0]);
    }

    public function test_small_images_are_not_enlarged(): void
    {
        Storage::fake('public');
        $r = app(ImageService::class)->convert(UploadedFile::fake()->image('small.png', 400, 300)->store('gallery/incoming', 'public'));
        $this->assertSame(400, $r['width']);
        $this->assertSame(300, $r['height']);
    }

    public function test_multi_upload_creates_one_converted_photo_per_file_and_shows_on_the_public_gallery(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff);

        Livewire::test(ManageGalleryImages::class)->callAction('create', [
            'photos' => [UploadedFile::fake()->image('a.jpg', 2400, 1600), UploadedFile::fake()->image('b.png', 1200, 1800)],
            'event_type' => 'mehndi',
        ])->assertHasNoActionErrors();

        $this->assertDatabaseCount('gallery_images', 2);
        $photo = GalleryImage::first();
        $this->assertSame('mehndi', $photo->event_type);
        $this->assertStringEndsWith('.webp', $photo->path);
        $this->assertNotEmpty($photo->width);
        Storage::disk('public')->assertExists([$photo->path, $photo->thumb_path]);
        $this->assertSame([], Storage::disk('public')->files('gallery/incoming')); // no leftover originals

        config(['aa.gallery_placeholders' => false]);
        $this->get('/gallery')->assertOk()->assertSee('storage/'.$photo->thumb_path, false)->assertDontSee('Photos are on their way');
    }

    public function test_deleting_a_photo_removes_its_files_and_staff_cannot_delete(): void
    {
        Storage::fake('public');
        $r = app(ImageService::class)->convert(UploadedFile::fake()->image('a.jpg', 800, 600)->store('gallery/incoming', 'public'));
        $photo = GalleryImage::create($r);

        $this->actingAs($this->staff);
        Livewire::test(ManageGalleryImages::class)->assertTableActionHidden('delete', $photo);

        $this->actingAs($this->owner);
        Livewire::test(ManageGalleryImages::class)->callTableAction('delete', $photo);
        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing([$r['path'], $r['thumb_path']]);
    }

    // ---------------- messages inbox ----------------

    public function test_opening_a_message_marks_it_read(): void
    {
        $m = ContactMessage::create(['name' => 'Ali', 'email' => 'ali@example.com', 'message' => 'Do you do chai at mehndis?']);
        $this->actingAs($this->staff);

        Livewire::test(ManageContactMessages::class)->assertCanSeeTableRecords([$m])->callTableAction('view', $m);
        $this->assertTrue($m->fresh()->is_read);

        Livewire::test(ManageContactMessages::class)->callTableAction('toggle', $m);
        $this->assertFalse($m->fresh()->is_read);
    }

    // ---------------- settings ----------------

    private function settingsInput(array $o = []): array
    {
        return array_merge([
            'phone' => '0300-1112223', 'whatsapp' => '923001112223', 'email' => 'hello@aaevents.pk', 'notification_email' => 'alerts@aaevents.pk',
            'instagram' => 'https://instagram.com/aaevents', 'facebook' => 'https://facebook.com/aaevents', 'map_embed_url' => '',
            'min_cups' => 12, 'min_lead_days' => 3, 'max_bookings_per_day' => 4,
            'cancellation_policy' => 'Free cancellation up to 7 days before.', 'advance_payment_policy' => '30% advance.',
            'seo_default_description' => 'Default description for Google.', 'google_analytics_id' => 'G-ABC123XYZ', 'search_console_code' => 'abc_DEF-123',
        ], $o);
    }

    public function test_owner_can_save_settings_and_the_website_uses_them_immediately(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(Settings::class)->fillForm($this->settingsInput())->call('save')->assertHasNoFormErrors()->assertNotified('Settings saved');

        $s = app(SettingsService::class);
        $this->assertSame('0300-1112223', $s->phone());
        $this->assertSame(12, $s->minCups());
        $this->assertSame(3, $s->minLeadDays());
        $this->assertSame(4, $s->maxBookingsPerDay());
        $this->assertSame('alerts@aaevents.pk', $s->notificationEmail());

        $this->get('/contact')->assertSee('0300-1112223')->assertSee('mailto:hello@aaevents.pk', false);
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('google-site-verification" content="abc_DEF-123"', $home);
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-ABC123XYZ', $home);
        \Illuminate\Support\Facades\Route::get('/_no-description', fn () => view('coming-soon', ['title' => 'Test'])); // a page with no description of its own
        $this->get('/_no-description')->assertSee('Default description for Google.', false);
        $this->get('/terms')->assertSee('Free cancellation up to 7 days before.')->assertSee('30% advance.');
    }

    public function test_saved_booking_rules_are_enforced_by_the_booking_form(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(Settings::class)->fillForm($this->settingsInput(['min_cups' => 20, 'min_lead_days' => 5]))->call('save');

        $item = MenuItem::first();
        $base = ['name' => 'Sara', 'phone' => '0301-1234567', 'email' => 's@example.com', 'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee', 'guests' => 50, 'idempotency_token' => 'x1'];
        $this->post('/book-now', $base + ['event_date' => now()->addDays(10)->toDateString(), 'drinks' => [$item->id => 15]])->assertSessionHasErrors('drinks');
        $this->post('/book-now', $base + ['event_date' => now()->addDays(4)->toDateString(), 'drinks' => [$item->id => 25]])->assertSessionHasErrors('event_date');
    }

    #[DataProvider('badSettings')]
    public function test_settings_are_validated(array $override, string $field): void
    {
        $this->actingAs($this->owner);
        Livewire::test(Settings::class)->fillForm($this->settingsInput($override))->call('save')->assertHasFormErrors([$field]);
    }

    public static function badSettings(): array
    {
        return [
            'whatsapp with plus and spaces' => [['whatsapp' => '+92 301 8160621'], 'whatsapp'],
            'whatsapp without 92' => [['whatsapp' => '03018160621'], 'whatsapp'],
            'min cups zero' => [['min_cups' => 0], 'min_cups'],
            'bad email' => [['email' => 'nope'], 'email'],
            'bad instagram link' => [['instagram' => 'not a link'], 'instagram'],
            'bad analytics id' => [['google_analytics_id' => 'UA-123'], 'google_analytics_id'],
            'search console tag pasted whole' => [['search_console_code' => '<meta name="x" content="y">'], 'search_console_code'],
        ];
    }

    public function test_staff_cannot_open_or_save_settings(): void
    {
        $this->actingAs($this->staff);
        Livewire::test(Settings::class)->assertForbidden();
        $this->assertFalse(Settings::canAccess());
    }

    public function test_owner_can_add_staff_with_a_hashed_password_and_staff_cannot_manage_users(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(ManageUsers::class)->callAction('create', ['name' => 'New Staff', 'email' => 'staff2@example.com', 'role' => 'staff', 'password' => 'a-long-password'])->assertHasNoActionErrors();

        $u = User::where('email', 'staff2@example.com')->firstOrFail();
        $this->assertFalse($u->isSuperAdmin());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-long-password', $u->password));

        $this->actingAs($this->staff);
        Livewire::test(ManageUsers::class)->assertForbidden();
    }

    // ---------------- never indexed ----------------

    public function test_admin_pages_are_marked_noindex_in_header_and_html_and_robots_txt(): void
    {
        $login = $this->get('/control-panel/login')->assertOk();
        $this->assertStringContainsString('noindex', $login->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $login->getContent());

        $this->actingAs($this->owner)->get('/control-panel/verify')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $robots = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString('Disallow: /control-panel', $robots);
        $this->assertStringContainsString('Disallow: /booking/', $robots);
    }

    public function test_the_edit_page_for_text_and_google_info_saves_seo_fields(): void
    {
        $page = \App\Models\Page::where('slug', 'about')->first();
        $this->actingAs($this->staff);

        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['heading' => 'New heading', 'meta_title' => 'New Google title', 'meta_description' => 'New Google description for the About page.'])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/about')->assertSee('New heading')->assertSee('New Google title')->assertSee('New Google description for the About page.');
    }

    public function test_staff_can_edit_a_landing_pages_faqs_and_google_info_and_the_site_follows(): void
    {
        $this->seed(\Database\Seeders\SeoPagesSeeder::class);
        $page = \App\Models\Page::where('slug', 'mehndi-coffee-stall-lahore')->first();
        $this->actingAs($this->staff);

        Livewire::test(\App\Filament\Resources\Pages\Pages\EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'faqs' => [['question' => 'Do you come at night?', 'answer' => 'Yes, evening events are our speciality.']],
                'meta_title' => 'Mehndi Stall Lahore | AA Events',
            ])->call('save')->assertHasNoFormErrors();

        $html = $this->get('/mehndi-coffee-stall-lahore')->assertOk()->getContent();
        $this->assertStringContainsString('Do you come at night?', $html);
        $this->assertStringContainsString('<title>Mehndi Stall Lahore | AA Events</title>', $html);
        $this->assertStringContainsString('"name":"Do you come at night?"', $html); // FAQPage schema follows the edit
        $this->assertStringContainsString('/mehndi-coffee-stall-lahore', $this->get('/sitemap.xml')->getContent());
    }

    public function test_new_reviews_are_not_real_by_default_so_they_stay_out_of_google_markup(): void
    {
        $this->actingAs($this->staff);
        Livewire::test(\App\Filament\Resources\Testimonials\Pages\ManageTestimonials::class)
            ->callAction('create', ['name' => 'Ayesha K.', 'quote' => 'Lovely coffee at our mehndi.', 'rating' => 5, 'is_active' => true])->assertHasNoActionErrors();

        $this->assertFalse(\App\Models\Testimonial::where('name', 'Ayesha K.')->first()->is_verified);
        $this->assertStringNotContainsString('"@type":"Review"', $this->get('/')->getContent());
    }
}