<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Mail\BookingReceivedMail;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\Colors;
use App\Support\YouTube;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HeroAndThemeTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '0jIeCAOkgcQ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
    }

    private function set(string $key, string $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    private function settingsInput(array $o = []): array
    {
        return array_merge([
            'phone' => '0301-8160621', 'whatsapp' => '923018160621', 'min_cups' => 10, 'min_lead_days' => 2,
            'hero_title' => 'Hero', 'hero_video_enabled' => true, 'hero_video_url' => 'https://youtu.be/'.self::ID,
            'color_primary' => '#6B1F2A', 'color_accent' => '#C9A25B', 'color_background' => '#FAF3E3', 'color_dark' => '#2B1810',
        ], $o);
    }

    // ---------------- YouTube link parsing ----------------

    public static function validLinks(): array
    {
        $id = self::ID;

        return array_map(fn ($u) => [$u], [
            "https://youtu.be/$id", "http://youtu.be/$id?t=10", "youtu.be/$id", "https://www.youtube.com/watch?v=$id",
            "https://youtube.com/watch?feature=share&v=$id&t=5s", "https://m.youtube.com/watch?v=$id", "https://www.youtube.com/shorts/$id",
            "https://www.youtube.com/embed/$id", "https://www.youtube-nocookie.com/embed/$id?rel=0", "https://www.youtube.com/live/$id",
            "https://music.youtube.com/watch?v=$id", "  https://youtu.be/$id  ", $id,
            // pasted embed code (Share > Embed), plain and with extra params
            '<iframe width="560" height="315" src="https://www.youtube.com/embed/'.$id.'?si=mjqwfbQsoHfSFIPU" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>',
            "<iframe src='https://www.youtube-nocookie.com/embed/$id'></iframe>", '<iframe src="//www.youtube.com/embed/'.$id.'?start=5&amp;rel=0"></iframe>',
            "https://www.youtube.com/embed/$id?si=abc123", "https://youtu.be/$id?si=abc&t=30", "https://www.youtube.com/watch?v=$id&t=42s",
            "https://youtube.com/shorts/$id?si=x", "https://www.youtube-nocookie.com/embed/$id?si=x&t=3",
        ]);
    }

    #[DataProvider('validLinks')]
    public function test_youtube_ids_are_extracted_from_every_common_link_shape(string $link): void
    {
        $this->assertSame(self::ID, YouTube::extractId($link));
    }

    public function test_embed_code_is_saved_as_a_clean_link_never_as_html(): void
    {
        $embed = '<iframe width="560" src="https://www.youtube.com/embed/'.self::ID.'?si=zz" title="x" allowfullscreen></iframe>';
        $this->assertSame('https://www.youtube.com/watch?v='.self::ID, YouTube::canonicalUrl($embed));
        $this->assertNull(YouTube::canonicalUrl('<iframe src="https://evil.com/x"></iframe>'));
    }

    public static function badLinks(): array
    {
        return array_map(fn ($u) => [$u], [
            '', '   ', 'hello', 'https://vimeo.com/123456789', 'https://www.youtube.com/watch', 'https://www.youtube.com/watch?v=short',
            'https://www.youtube.com/playlist?list=PL1234567890A', 'https://youtube.com.evil.com/watch?v='.self::ID,
            'https://evil.com/youtu.be/'.self::ID, 'https://evil.com/watch?v='.self::ID, 'javascript:alert(1)', 'https://youtu.be/',
            'https://youtu.be/'.self::ID.'extra', '<iframe src="https://evil.com/embed/'.self::ID.'"></iframe>', '<iframe width="560"></iframe>', '<iframe src="https://www.youtube.com/embed/short"></iframe>', 'https://www.youtube.com/channel/UC1234567890123456789012', '<script>alert(1)</script>',
        ]);
    }

    #[DataProvider('badLinks')]
    public function test_bad_links_never_produce_an_id(string $link): void
    {
        $this->assertNull(YouTube::extractId($link));
    }

    // ---------------- hero: video, poster, fallbacks ----------------

    public function test_home_hero_has_the_default_video_container_and_a_poster_but_no_iframe_in_the_html(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="hero-video" data-video-id="'.self::ID.'"', $html);
        $this->assertStringNotContainsString('<iframe', $html, 'the video is injected by JavaScript after the page is idle');
        $this->assertStringNotContainsString('placeholder-hero-poster.svg', $html, 'no cup illustration');
        $this->assertStringContainsString('bg-[#14110f]', $html, 'plain dark neutral hero background');
        $this->assertStringNotContainsString('rel="preload" as="image"', $html, 'nothing to preload without a poster');
        $this->assertStringNotContainsString('hero-3d', $html);
        $this->assertStringContainsString('bg-black/30', $html, 'light neutral scrim');
        $this->assertStringNotContainsString('from-maroon', $html, 'no maroon gradient over the hero');
        $this->assertStringContainsString('hero-text', $html);
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    public function test_switching_the_video_off_or_saving_a_bad_link_keeps_only_the_poster(): void
    {
        $this->set('hero_video_enabled', '0');
        SettingsService::flush();
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('id="hero-video"', $html);
        $this->assertStringContainsString('bg-[#14110f]', $html);

        $this->set('hero_video_enabled', '1');
        $this->set('hero_video_url', 'https://vimeo.com/123');
        SettingsService::flush();
        $this->assertStringNotContainsString('id="hero-video"', $this->get('/')->getContent());
    }

    public function test_an_uploaded_poster_replaces_the_placeholder(): void
    {
        $this->set('hero_poster', 'hero/my-poster.webp');
        SettingsService::flush();

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('storage/hero/my-poster.webp', $html);
        $this->assertStringNotContainsString('placeholder-hero-poster.svg', $html);
    }

    public function test_the_3d_hero_is_completely_gone(): void
    {
        $this->assertFileDoesNotExist(resource_path('js/hero3d.js'));
        $this->assertStringNotContainsString('three', strtolower(file_get_contents(base_path('package.json'))));
        $js = file_get_contents(resource_path('js/app.js'));
        foreach (['hero3d', 'Hero3D', 'three'] as $needle) {
            $this->assertStringNotContainsString($needle, $js);
        }
        // the JS keeps the safety rules: reduced motion, data saver, slow connections, hidden tab
        foreach (['reduceMotion', 'saveData', 'slow-2g|2g|3g', 'document.hidden', 'youtube-nocookie.com', 'disablekb: 1', 'loop: 1'] as $must) {
            $this->assertStringContainsString($must, $js);
        }
    }

    // ---------------- admin: video settings ----------------

    public function test_owner_can_save_the_video_settings(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Settings::class)->fillForm($this->settingsInput([
            'hero_video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3',
            'hero_poster' => [UploadedFile::fake()->image('poster.jpg', 1600, 900)],
        ]))->call('save')->assertHasNoFormErrors();

        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', Setting::where('key', 'hero_video_url')->value('value'));
        $this->assertSame('dQw4w9WgXcQ', app(SettingsService::class)->heroVideoId());
        $this->assertStringStartsWith('hero/', Setting::where('key', 'hero_poster')->value('value'));
        $this->get('/')->assertSee('data-video-id="dQw4w9WgXcQ"', false)->assertSee('storage/hero/', false);

        Livewire::test(Settings::class)->fillForm($this->settingsInput(['hero_video_enabled' => false]))->call('save')->assertHasNoFormErrors();
        $this->assertSame('0', Setting::where('key', 'hero_video_enabled')->value('value'));
        $this->assertNull(app(SettingsService::class)->heroVideoId());
    }

    public function test_a_bad_link_gets_a_friendly_error_and_nothing_is_saved(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Settings::class)->fillForm($this->settingsInput(['hero_video_url' => 'https://vimeo.com/1']))->call('save')
            ->assertHasFormErrors(['hero_video_url']);
        Livewire::test(Settings::class)->fillForm($this->settingsInput(['hero_video_url' => '']))->call('save')
            ->assertHasFormErrors(['hero_video_url' => 'required']);
        $this->assertNotSame('https://vimeo.com/1', Setting::where('key', 'hero_video_url')->value('value'));

        // empty link is fine when the video switch is off
        Livewire::test(Settings::class)->fillForm($this->settingsInput(['hero_video_url' => '', 'hero_video_enabled' => false]))->call('save')->assertHasNoFormErrors();
    }

    // ---------------- colours ----------------

    public function test_hex_colours_are_validated(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        foreach (['red', '#FFF', '#GGGGGG', '6B1F2A', '#6B1F2A00'] as $bad) {
            Livewire::test(Settings::class)->fillForm($this->settingsInput(['color_primary' => $bad]))->call('save')->assertHasFormErrors(['color_primary']);
        }
        $this->assertTrue(Colors::isHex('#aabbcc'));
        $this->assertFalse(Colors::isHex('#abc'));
    }

    public function test_default_colours_output_no_override_and_custom_colours_show_immediately(): void
    {
        $this->assertStringNotContainsString('id="aa-theme"', $this->get('/')->getContent());

        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(Settings::class)->fillForm($this->settingsInput([
            'color_primary' => '#112233', 'color_accent' => '#ddaa00', 'color_background' => '#fffef5', 'color_dark' => '#0a0a0a',
        ]))->call('save')->assertHasNoFormErrors();

        $this->assertSame('#DDAA00', Setting::where('key', 'color_accent')->value('value'), 'stored upper-case');
        foreach (['/', '/menu', '/book-now', '/about', '/definitely-missing'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertStringContainsString('<style id="aa-theme">:root{--color-maroon:#112233;--color-gold:#DDAA00;--color-cream:#FFFEF5;--color-coffee:#0A0A0A;', $html, $path);
            $this->assertStringContainsString('<meta name="theme-color" content="#112233">', $html);
        }
    }

    public function test_emails_use_the_saved_colours(): void
    {
        $this->set('color_primary', '#112233');
        $this->set('color_accent', '#DDAA00');
        SettingsService::flush();
        $b = Booking::create([
            'reference' => 'AAE-2026-0001', 'name' => 'Sara', 'phone' => '03011234567', 'email' => 's@example.com', 'event_date' => now()->addDays(5),
            'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'Hall', 'guests' => 10, 'total_cups' => 10, 'estimated_total' => 3000,
        ]);

        $html = (new BookingReceivedMail($b))->render();
        $this->assertStringContainsString('#112233', $html);
        $this->assertStringContainsString('#DDAA00', $html);
        $this->assertStringNotContainsString('#6B1F2A', $html);
        $this->assertStringNotContainsString('#C9A25B', $html);
    }

    public function test_reset_to_original_colours_restores_them_and_removes_the_override(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $this->set('color_primary', '#112233');
        SettingsService::flush();
        $this->assertStringContainsString('id="aa-theme"', $this->get('/')->getContent());

        Livewire::test(Settings::class)->call('resetColours')->assertNotified('Original colours restored');

        $this->assertSame('#6B1F2A', Setting::where('key', 'color_primary')->value('value'));
        $this->assertStringNotContainsString('id="aa-theme"', $this->get('/')->getContent());
    }

    public function test_hard_to_read_combinations_get_a_warning_and_the_originals_do_not(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $page = Livewire::test(Settings::class)->fillForm($this->settingsInput());
        $this->assertSame([], $page->instance()->contrastWarnings());

        $bad = Livewire::test(Settings::class)->fillForm($this->settingsInput(['color_dark' => '#FAF5E5', 'color_background' => '#FAF3E3']));
        $warnings = $bad->instance()->contrastWarnings();
        $this->assertNotEmpty($warnings);
        $this->assertStringContainsString('hard to read', $warnings[0]);
        $bad->assertSee('some text may be hard to read');
    }

    public function test_contrast_maths(): void
    {
        $this->assertEqualsWithDelta(21.0, Colors::contrast('#000000', '#FFFFFF'), 0.01);
        $this->assertEqualsWithDelta(1.0, Colors::contrast('#abcdef', '#abcdef'), 0.001);
        $d = Colors::DEFAULTS;
        $this->assertGreaterThanOrEqual(4.5, Colors::contrast($d['dark'], $d['background']));
        $this->assertGreaterThanOrEqual(4.5, Colors::contrast($d['background'], $d['primary']));
        $this->assertGreaterThanOrEqual(4.5, Colors::contrast($d['dark'], $d['accent']));
        $this->assertSame('#808080', Colors::mix('#000000', '#FFFFFF', 0.5));
    }

    public function test_staff_cannot_open_or_change_video_or_colour_settings(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(Settings::class)->assertForbidden();
        $this->assertSame(0, Setting::where('key', 'color_primary')->count());
        $this->assertNull(Setting::where('key', 'color_primary')->value('value'));
    }
}
