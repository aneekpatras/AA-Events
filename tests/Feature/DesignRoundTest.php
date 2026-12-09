<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SeoPagesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignRoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class]);
    }

    private function input(array $o = []): array
    {
        return array_merge([
            'phone' => '0301-8160621', 'whatsapp' => '923018160621', 'min_cups' => 10, 'min_lead_days' => 2, 'hero_title' => 'Hero',
            'hero_video_enabled' => true, 'hero_video_url' => 'https://youtu.be/0jIeCAOkgcQ',
            'color_primary' => '#6B1F2A', 'color_accent' => '#C9A25B', 'color_background' => '#FAF3E3', 'color_dark' => '#2B1810',
        ], $o);
    }

    private function set(string $k, string $v): void
    {
        Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        SettingsService::flush();
    }

    // ---------------- hero: scrim, no zoom, self-hosted video ----------------

    public function test_hero_has_only_a_light_neutral_scrim_and_text_shadow_class_and_no_zoom(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('bg-black/30', $html);
        $this->assertStringNotContainsString('from-maroon', $html);
        $this->assertStringContainsString('hero-text', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString('scale(1.22)', $css);
        $this->assertMatchesRegularExpression('/\.hero-text\s*\{[^}]*text-shadow/', $css);
        $this->assertStringContainsString('width: 177.78vh; min-width: 100%', $css, 'cover sizing kept');
    }

    public function test_without_an_uploaded_file_the_youtube_video_is_used(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('id="hero-video" data-video-id="0jIeCAOkgcQ"', $html);
        $this->assertStringNotContainsString('<video', $html);
        $this->assertStringContainsString('rel="preconnect" href="https://www.youtube-nocookie.com"', $html);
    }

    public function test_an_uploaded_video_file_is_used_first_with_the_right_attributes_and_the_poster(): void
    {
        $this->set('hero_video_file', 'hero/loop.mp4');
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<video id="hero-video-file" class="hero-video-file" autoplay muted loop playsinline preload="auto"\s+disablepictureinpicture/', $html);
        $this->assertStringNotContainsString('placeholder-hero-poster.svg', $html, 'no cup illustration: a plain dark hero until a poster is uploaded');
        $this->assertStringContainsString('data-src="', $html);
        $this->assertStringContainsString('storage/hero/loop.mp4', $html);
        $this->assertStringContainsString('data-type="video/mp4"', $html);
        $this->assertStringNotContainsString('<source', $html.substr(0, strpos($html, '<script>(function(){var v=document.getElementById')), 'no file is requested by the markup itself');
        $this->assertStringNotContainsString('data-video-id', $html, 'YouTube is only the fallback');
        $this->assertStringNotContainsString('youtube-nocookie', $html);
        $this->assertStringContainsString('prefers-reduced-motion', $html, 'inline guard: reduced motion / data saver / slow network never load the file');
        $this->assertNull(app(SettingsService::class)->heroVideoId());
    }

    public function test_webm_files_get_the_webm_type_and_switching_the_video_off_hides_everything(): void
    {
        $this->set('hero_video_file', 'hero/loop.webm');
        $this->assertStringContainsString('data-type="video/webm"', $this->get('/')->getContent());

        $this->set('hero_video_enabled', '0');
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('<video', $html);
        $this->assertStringNotContainsString('data-video-id', $html);
        $this->assertStringNotContainsString('placeholder-hero-poster.svg', $html);
    }

    public function test_an_unexpected_file_type_saved_in_settings_is_never_rendered(): void
    {
        $this->set('hero_video_file', 'hero/malware.exe');
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('<video', $html);
        $this->assertStringContainsString('data-video-id', $html, 'falls back to YouTube');
    }

    public function test_owner_can_upload_an_mp4_or_webm_and_it_is_stored(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Settings::class)->fillForm($this->input(['hero_video_file' => [UploadedFile::fake()->create('loop.mp4', 5000, 'video/mp4')]]))
            ->call('save')->assertHasNoFormErrors();

        $path = Setting::where('key', 'hero_video_file')->value('value');
        $this->assertStringStartsWith('hero/', $path);
        $this->assertStringEndsWith('.mp4', $path);
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertSee('<video id="hero-video-file"', false);

        Livewire::test(Settings::class)->fillForm($this->input(['hero_video_file' => [UploadedFile::fake()->create('clip.webm', 1000, 'video/webm')]]))
            ->call('save')->assertHasNoFormErrors();
        $this->assertStringEndsWith('.webm', Setting::where('key', 'hero_video_file')->value('value'));
    }

    #[DataProvider('badVideos')]
    public function test_wrong_video_types_and_oversize_files_are_rejected(string $name, string $mime, int $kb): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Settings::class)->fillForm($this->input(['hero_video_file' => [UploadedFile::fake()->create($name, $kb, $mime)]]))
            ->call('save')->assertHasFormErrors(['hero_video_file']);
        $this->assertNull(Setting::where('key', 'hero_video_file')->value('value'));
    }

    public static function badVideos(): array
    {
        return [
            'avi' => ['clip.avi', 'video/x-msvideo', 1000],
            'mov' => ['clip.mov', 'video/quicktime', 1000],
            'exe' => ['run.exe', 'application/x-msdownload', 100],
            'svg' => ['x.svg', 'image/svg+xml', 10],
            'html' => ['x.html', 'text/html', 10],
            'too big (25.1 MB)' => ['big.mp4', 'video/mp4', 25700],
        ];
    }

    public function test_the_upload_limit_allows_25_mb_files_through_livewire(): void
    {
        $this->assertContains('max:51200', config('livewire.temporary_file_upload.rules'));
    }

    public function test_staff_cannot_upload_the_hero_video(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(Settings::class)->assertForbidden();
    }

    // ---------------- wording: stall -> event (UI only) ----------------

    public function test_visible_ui_says_event_not_stall(): void
    {
        foreach (['/', '/menu', '/gallery', '/about', '/contact', '/book-now', '/terms', '/coffee-stall-dha-lahore', '/no-such-page'] as $path) {
            $html = $this->get($path)->getContent();
            $body = preg_replace('#<(head|script|style)\b.*?</\1>#si', '', $html);   // visible markup only (meta/JSON-LD are SEO)
            $body = preg_replace('/\b(?:alt|aria-label|title|content)="[^"]*"/i', '', $body);
            $text = strip_tags($body);
            $this->assertStringNotContainsString('Book Your Stall', $text, $path);
            $this->assertStringNotContainsString('Book your stall', $text, $path);
            $this->assertStringContainsString('Book Your Event', $text, $path);
        }
        $this->assertStringContainsString('Live Coffee &amp; Drinks for Your Lahore Event', $this->get('/')->getContent());
        $this->assertStringContainsString('Book your event', $this->get('/book-now')->getContent());
    }

    public function test_seo_urls_titles_descriptions_and_keyword_copy_are_unchanged(): void
    {
        $page = Page::where('slug', 'coffee-stall-for-wedding-lahore')->first();
        $html = $this->get('/coffee-stall-for-wedding-lahore')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Coffee Stall for Weddings in Lahore | AA Events</title>', $html);
        $this->assertStringContainsString('Book a live coffee bar for your wedding in Lahore', $html);
        $this->assertStringContainsString('live coffee stall', strtolower($page->content));
        $this->assertStringContainsString('/coffee-stall-for-wedding-lahore', $this->get('/sitemap.xml')->getContent());
        foreach (['mehndi-coffee-stall-lahore', 'mocktail-stall-for-events-lahore', 'chai-karak-stall-for-events-lahore', 'corporate-event-coffee-stall-lahore', 'coffee-stall-dha-lahore'] as $slug) {
            $this->get('/'.$slug)->assertOk();
        }
        $this->assertStringContainsString('Coffee Stall for Weddings in Lahore', $this->get('/')->getContent()); // footer/menu link text
    }

    public function test_emails_say_event(): void
    {
        $b = \App\Models\Booking::create(['reference' => 'AAE-2026-0001', 'name' => 'Sara', 'phone' => '03011234567', 'email' => 's@e.co', 'event_date' => now()->addDays(5), 'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'V', 'guests' => 5, 'total_cups' => 10, 'estimated_total' => 3000]);
        $html = (new \App\Mail\BookingAdminAlertMail($b))->render();
        $this->assertStringContainsString('just booked an event', $html);
        $this->assertStringNotContainsString('just booked a stall', $html);
        $this->assertStringNotContainsString('mocktail stalls', (new \App\Mail\BookingReceivedMail($b))->render());
    }

    // ---------------- typography ----------------

    public function test_new_font_pairing_is_installed_self_hosted_and_limited_to_three_files(): void
    {
        $pkg = file_get_contents(base_path('package.json'));
        foreach (['@fontsource/cormorant-garamond', '@fontsource-variable/manrope'] as $dep) {
            $this->assertStringContainsString($dep, $pkg);
        }
        foreach (['playfair', 'great-vibes', 'fontsource-variable/inter'] as $old) {
            $this->assertStringNotContainsString($old, $pkg);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString("--font-serif: 'Cormorant Garamond'", $css);
        $this->assertStringContainsString("--font-sans: 'Manrope Variable'", $css);
        $this->assertStringContainsString('font-display: swap', $css);
        $this->assertSame(1, preg_match_all('/@font-face/', $css), 'one own @font-face (Manrope); Cormorant comes from two latin-only imports');
        $this->assertSame(2, preg_match_all('/@import \'@fontsource\/cormorant-garamond\/latin-/', $css));
        $this->assertStringNotContainsString('Great Vibes', $css);

        foreach (glob(resource_path('views/{,*/,*/*/}*.blade.php'), GLOB_BRACE) as $view) {
            $this->assertStringNotContainsString('Playfair', file_get_contents($view), $view);
            $this->assertStringNotContainsString('font-script', file_get_contents($view), "$view still uses the removed script font");
        }
    }

    // ---------------- thin borders ----------------

    public function test_frames_are_one_thin_line_without_an_inner_second_frame(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.frame\s*\{[^}]*box-shadow: var\(--shadow-soft\)/', $css);
        $this->assertDoesNotMatchRegularExpression('/\.frame\s*\{[^}]*border-gold/', $css, 'no hard gold line on cards any more');
        $this->assertDoesNotMatchRegularExpression('/\.frame::after/', $css);

        foreach (glob(resource_path('views/{,*/,*/*/}*.blade.php'), GLOB_BRACE) as $view) {
            if (str_contains($view, DIRECTORY_SEPARATOR.'emails'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/border-gold\/(50|60|70)/', file_get_contents($view), "$view still has a heavy gold border");
        }
    }

    // ---------------- "Why AA Events" bento ----------------

    public function test_why_section_is_an_asymmetric_numbered_grid_with_the_same_four_messages(): void
    {
        $html = $this->get('/')->getContent();
        preg_match('#Why AA Events.*?(?=How it works)#s', $html, $m);
        $section = $m[0] ?? '';

        $this->assertSame(4, preg_match_all('/<article[^>]*data-reveal/', $section));
        foreach (['01', '02', '03', '04'] as $n) {
            $this->assertStringContainsString('>'.$n.'</span>', $section);
        }
        $this->assertStringContainsString('lg:col-span-7', $section);
        $this->assertStringContainsString('lg:col-span-5', $section);
        $this->assertStringContainsString('motion-safe:hover:', $section, 'hover motion only when motion is allowed');
        $this->assertStringNotContainsString('lg:grid-cols-4', $section, 'no longer the generic 4-column icon grid');
        foreach (['Nescafe coffee, live', 'We serve all of Lahore', 'A menu for everyone', 'A setup that looks good'] as $title) {
            $this->assertStringContainsString($title, $section);
        }
    }

    // ---------------- drink cards ----------------

    public function test_booking_page_shows_each_drink_as_a_product_card_with_stepper(): void
    {
        MenuItem::where('name', 'Cappuccino')->update(['image' => 'menu/cappuccino.webp']);
        $html = $this->get('/book-now')->assertOk()->getContent();

        $active = MenuItem::active()->count();
        $this->assertSame($active, preg_match_all('/<article[^>]*class="[^"]*border/', substr($html, strpos($html, 'id="drinks"'))));
        $this->assertStringContainsString('storage/menu/cappuccino.webp', $html);
        $this->assertStringContainsString('placeholder-drink-card.svg', $html, 'placeholder when there is no photo');
        $this->assertSame($active, preg_match_all('/name="drinks\[\d+\]"/', $html));
        $this->assertStringContainsString('Chilled black tea with sweet, juicy peach.', $html, 'description shown');
        $this->assertStringContainsString('Rs. 300', $html);
        $this->assertStringContainsString('aria-label="One more Karak Chai"', $html);
        $this->assertStringContainsString("n(", $html);
        $this->assertStringContainsString('shadow-[0_0_0_1px_var(--color-gold)]', $html, 'selected cards are highlighted');
        $this->assertStringContainsString("x-text=\"'× ' + n(", $html, 'quantity badge');
        $this->assertSame(0, preg_match('/<img(?![^>]*\bwidth=)[^>]*>/i', substr($html, strpos($html, 'id="drinks"'))), 'every drink image has width/height');
        $this->assertStringContainsString('loading="lazy"', $html);
        foreach (['Juices &amp; Iced Tea', 'Mocktails', 'Coffee &amp; Tea'] as $cat) {
            $this->assertStringContainsString($cat, $html, 'category headings kept');
        }
    }

    public function test_menu_page_uses_the_same_card_without_the_stepper(): void
    {
        $html = $this->get('/menu')->assertOk()->getContent();

        $this->assertStringContainsString('placeholder-drink-card.svg', $html);
        $this->assertStringContainsString('data-counter="200"', $html);
        $this->assertStringNotContainsString('name="drinks[', $html);
        $this->assertStringNotContainsString('One more', $html);
        $this->assertSame(MenuItem::active()->count(), preg_match_all('/<article[^>]*data-tilt/', $html));
        $this->assertStringContainsString('per cup', $html);
    }

    public function test_booking_still_submits_with_the_new_cards(): void
    {
        $item = MenuItem::where('name', 'Karak Chai')->first();
        $this->post('/book-now', [
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com', 'event_date' => now()->addDays(6)->toDateString(),
            'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee', 'guests' => 100, 'event_start_time' => '18:00', 'event_end_time' => '22:00',
            'drinks' => [$item->id => 12], 'idempotency_token' => 'design-1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', ['total_cups' => 12, 'estimated_total' => 2400]);
    }
}
