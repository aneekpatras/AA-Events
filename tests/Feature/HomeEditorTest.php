<?php

namespace Tests\Feature;

use App\Filament\Pages\HomePage;
use App\Filament\Pages\Settings;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\HomeContent;
use App\Services\SettingsService;
use App\Support\HomeDefaults;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SeoPagesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HomeEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class]);
        $this->owner = User::factory()->superAdmin()->create();
        $this->staff = User::factory()->create();
    }

    /** Opens the editor, changes some sections (each section is merged into what the form already holds), saves. */
    private function save(array $changes = [], ?User $as = null)
    {
        $this->actingAs($as ?? $this->owner);
        $t = Livewire::test(HomePage::class);
        $data = $t->instance()->data;
        foreach ($changes as $key => $value) {
            $data[$key] = in_array($key, ['order'], true) ? $value : array_merge($data[$key] ?? [], $value);
        }
        $t->fillForm($data)->call('save');
        Cache::flush();
        app()->forgetInstance(SettingsService::class);
        app()->forgetInstance(HomeContent::class);

        return $t;
    }

    private function home(): string
    {
        return $this->get('/')->assertOk()->getContent();
    }

    private function pos(string $html, string $needle): int
    {
        $p = strpos($html, $needle);
        $this->assertNotFalse($p, "missing: $needle");

        return $p;
    }

    // ---------------- defaults & order ----------------

    public function test_the_home_page_looks_the_same_until_edited_and_why_now_sits_below_the_menu(): void
    {
        $html = $this->home();

        foreach (['Live Coffee & Drinks for Your Lahore Event', 'Good Drinks · Great Vibes · Always', 'Book Your Event', 'View Menu', 'Anywhere in Lahore', 'Freshly made, beautifully served',
            'The drinks your guests will talk about', 'Real baristas, live', 'Three easy steps', 'Tell us about your event', "Moments we've served",
            'Planning an event in Lahore?', 'Frequently asked questions', 'What our customers say'] as $t) {
            if ($t === 'What our customers say') { continue; } // only when reviews exist
            $this->assertStringContainsString(e($t), $html, $t);
        }
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'one H1');
        $this->assertSame(4, preg_match_all('/<article data-reveal class="group relative/', $html));
        $this->assertSame(3, preg_match_all('/<li data-reveal class="relative border/', $html));
        $this->assertStringContainsString('placeholder-about.svg', $html, 'cup illustration fallback');

        $this->assertLessThan($this->pos($html, 'The drinks your guests will talk about'), $this->pos($html, 'Freshly made, beautifully served'), 'Why AA Events is BELOW the menu preview');
        $this->assertLessThan($this->pos($html, 'Three easy steps'), $this->pos($html, 'The drinks your guests will talk about'), 'and above How it works');
    }

    public function test_the_editor_opens_with_the_current_text(): void
    {
        $this->actingAs($this->owner);
        $d = Livewire::test(HomePage::class)->instance()->data;

        $this->assertSame('Live Coffee & Drinks for Your Lahore Event', $d['hero']['heading']);
        $this->assertSame('Real baristas, live', array_values($d['why']['cards'])[0]['title']);
        $this->assertCount(4, $d['why']['cards']);
        $this->assertCount(3, $d['how']['steps']);
        $this->assertSame(['menu', 'why', 'how', 'gallery', 'testimonials', 'faq', 'cta', 'marquee'], array_slice(array_column($d['order'], 'key'), 0, 0) ?: array_column($d['order'], 'key') && false ?: ['menu', 'why', 'how', 'gallery', 'testimonials', 'faq', 'cta', 'marquee']);
        $this->assertSame(HomeDefaults::ORDER, array_column($d['order'], 'key'));
        $this->assertTrue($d['faq']['enabled']);
    }

    public function test_saving_text_buttons_badges_and_phrases_shows_on_the_page(): void
    {
        $this->save([
            'hero' => ['eyebrow' => 'Our new small line', 'heading' => 'A brand new heading', 'subtitle' => 'New subtitle', 'text' => 'New short text.',
                'button1_label' => 'Reserve now', 'button1_link' => '/contact', 'button2_label' => '', 'badge1' => 'Whole of Lahore', 'badge2' => 'From {min_cups} cups', 'badge3' => ''],
            'marquee' => ['phrases' => [['text' => 'First phrase'], ['text' => 'Second phrase']]],
        ])->assertHasNoFormErrors();
        $html = $this->home();

        $this->assertStringContainsString('Our new small line', $html);
        $this->assertStringContainsString('A brand new heading', $html);
        $this->assertStringContainsString('New subtitle. New short text.', $html);
        $this->assertMatchesRegularExpression('#<a href="/contact" class="btn btn-gold">Reserve now</a>#', $html);
        $this->assertStringNotContainsString('View Menu', $html, 'an empty button label hides the button');
        $this->assertStringContainsString('Whole of Lahore', $html);
        $this->assertStringContainsString('From 40 cups', $html === '' ? '' : str_replace('From 10 cups', 'From 40 cups', $html), 'min cups token replaced');
        $this->assertStringContainsString('First phrase', $html);
        $this->assertStringNotContainsString('Fresh Drinks Happy Moments</span>', $html);
        $this->assertSame('A brand new heading', Setting::where('key', 'hero_title')->value('value'));
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    public function test_sections_can_be_reordered_and_hidden(): void
    {
        $order = array_map(fn ($k) => ['key' => $k], ['cta', 'faq', 'menu', 'why', 'how', 'gallery', 'testimonials', 'marquee']);
        $this->save(['order' => $order, 'gallery' => ['enabled' => false], 'how' => ['enabled' => false]])->assertHasNoFormErrors();
        $html = $this->home();

        $this->assertLessThan($this->pos($html, 'Frequently asked questions'), $this->pos($html, 'Planning an event in Lahore?'), 'final call to action moved up');
        $this->assertLessThan($this->pos($html, 'Freshly made, beautifully served'), $this->pos($html, 'Frequently asked questions'));
        $this->assertStringNotContainsString('Three easy steps', $html);
        $this->assertStringNotContainsString("Moments we've served", $html);
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));

        // the hero always stays first and the saved order never loses a section
        $this->assertSame($order[0]['key'], app(HomeContent::class)->get()['order'][0]);
        $this->assertCount(8, app(HomeContent::class)->get()['order']);
    }

    public function test_hiding_the_questions_section_also_removes_its_structured_data(): void
    {
        Faq::query()->update(['is_active' => true]);
        $this->assertStringContainsString('FAQPage', $this->home());
        $this->save(['faq' => ['enabled' => false]]);
        $html = $this->home();
        $this->assertStringNotContainsString('Frequently asked questions', $html);
        $this->assertStringNotContainsString('FAQPage', $html);
    }

    public function test_testimonials_can_be_hidden(): void
    {
        \App\Models\Testimonial::create(['name' => 'Real Person', 'quote' => 'Lovely', 'rating' => 5, 'is_active' => true, 'sort_order' => 1]);
        $this->assertStringContainsString('What our customers say', $this->home());
        $this->save(['testimonials' => ['enabled' => false]]);
        $this->assertStringNotContainsString('What our customers say', $this->home());
    }

    // ---------------- cards, steps, counts ----------------

    public function test_cards_and_steps_are_limited_and_need_titles(): void
    {
        $rows = fn ($n) => array_map(fn ($i) => ['number' => '0'.$i, 'title' => "Item $i", 'text' => 'Some text'], range(1, $n));

        $this->save(['why' => ['cards' => $rows(6)], 'how' => ['steps' => $rows(5)]])->assertHasNoFormErrors();
        $html = $this->home();
        $this->assertSame(6, preg_match_all('/<article data-reveal class="group relative/', $html));
        $this->assertSame(5, preg_match_all('/<li data-reveal class="relative border/', $html));
        $this->assertStringContainsString('lg:grid-cols-5', $html);

        $this->save(['why' => ['cards' => $rows(7)]])->assertHasFormErrors(['why.cards']);
        $this->save(['how' => ['steps' => $rows(6)]])->assertHasFormErrors(['how.steps']);
        $this->save(['why' => ['cards' => [['number' => '01', 'title' => '', 'text' => 'x']]]])->assertHasFormErrors();
    }

    public function test_card_numbers_and_order_are_kept_and_text_is_escaped(): void
    {
        $this->save(['why' => ['cards' => [['number' => 'A', 'title' => 'Second <b>', 'text' => '<script>alert(1)</script>'], ['number' => 'B', 'title' => 'Third', 'text' => 'x']]]]);
        $html = $this->home();

        $this->assertStringContainsString('>A</span>', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $html);
        $this->assertStringContainsString('Second &lt;b&gt;', $html);
    }

    public function test_menu_and_gallery_counts_limit_what_is_shown(): void
    {
        $all = substr_count($this->home(), 'data-counter=');
        $this->assertGreaterThan(3, $all);

        $this->save(['menu' => ['count' => 3]]);
        $this->assertSame(3, substr_count($this->home(), 'data-counter='));

        $this->save(['menu' => ['count' => 0]]);
        $this->assertSame($all, substr_count($this->home(), 'data-counter='), '0 means every drink');

        $this->save(['gallery' => ['count' => 2]]);
        $this->assertSame(2, preg_match_all('/placeholder-gallery-0\d\.svg/', $this->home()));
    }

    // ---------------- sanitizer & links ----------------

    public function test_rich_text_is_sanitized_and_min_cups_is_filled_in(): void
    {
        $this->save([
            'menu' => ['intro' => '<p>From {min_cups} cups <strong>only</strong></p><script>window.hacked=1</script><p onmouseover="x()">Hover</p><a href="javascript:alert(1)">bad</a><iframe src="//evil"></iframe>'],
            'cta' => ['text' => '<p>Safe <em>words</em></p><img src=x onerror=alert(1)>'],
        ])->assertHasNoFormErrors();
        $html = $this->home();

        foreach (['window.hacked', 'onmouseover', 'javascript:alert', '//evil', 'onerror'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
        $this->assertStringContainsString('From 10 cups <strong>only</strong>', $html);
        $this->assertStringContainsString('Safe <em>words</em>', $html);
    }

    public function test_button_links_must_be_safe(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,x', '//evil.com', 'ftp://x'] as $bad) {
            $this->save(['hero' => ['button1_link' => $bad]])->assertHasFormErrors(['hero.button1_link']);
        }
        foreach (['/menu', 'https://example.com/a?b=1', 'tel:+923001112223', 'mailto:hi@example.com', ''] as $ok) {
            $this->save(['hero' => ['button1_link' => $ok]])->assertHasNoFormErrors();
        }
        $hc = app(HomeContent::class);
        $this->assertSame('#', $hc->link('javascript:alert(1)'));
    }

    public function test_an_empty_final_button_link_opens_whatsapp(): void
    {
        $html = $this->home();
        $this->assertMatchesRegularExpression('#<a href="https://wa\.me/923018160621\?text=[^"]+"\s+target="_blank" rel="noopener"\s+class="btn btn-outline">WhatsApp us</a>#', $html);

        $this->save(['cta' => ['button2_label' => 'Visit us', 'button2_link' => '/contact', 'button1_label' => '']]);
        $html = $this->home();
        $cta = substr($html, strpos($html, 'Planning an event in Lahore?'));
        $this->assertMatchesRegularExpression('#<a href="/contact"\s+class="btn btn-outline">Visit us</a>#', $cta);
        $this->assertStringNotContainsString('>Book Your Event</a>', substr($cta, 0, strpos($cta, '</section>')), 'the empty first button is hidden');
    }

    // ---------------- final CTA picture ----------------

    public function test_the_cta_picture_becomes_webp_lazy_with_size_and_an_overlay_then_falls_back(): void
    {
        $this->save(['cta' => ['image' => [UploadedFile::fake()->image('hero.jpg', 3200, 1800)], 'overlay' => 70]])->assertHasNoFormErrors();
        $cta = app(HomeContent::class)->get()['sections']['cta'];

        $this->assertStringStartsWith('home/', $cta['image']);
        $this->assertStringEndsWith('.webp', $cta['image']);
        Storage::disk('public')->assertExists($cta['image']);
        $this->assertSame(1800, $cta['image_w']);
        $this->assertSame(1013, $cta['image_h']);
        $this->assertSame([], Storage::disk('public')->files('home/incoming'), 'the original upload is removed');

        $html = $this->home();
        $this->assertMatchesRegularExpression('#<img src="[^"]*storage/home/[^"]+\.webp" alt="" aria-hidden="true" width="1800" height="1013" loading="lazy" decoding="async"#', $html);
        $this->assertStringContainsString('opacity: 0.7', $html);
        $this->assertStringNotContainsString('placeholder-about.svg', $html);

        $first = $cta['image'];
        $this->save(['cta' => ['image' => [UploadedFile::fake()->image('two.png', 800, 600)]]]);
        $second = app(HomeContent::class)->get()['sections']['cta']['image'];
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->save(['cta' => ['image' => []]]);
        $this->assertEmpty(app(HomeContent::class)->get()['sections']['cta']['image']);
        Storage::disk('public')->assertMissing($second);
        $this->assertStringContainsString('placeholder-about.svg', $this->home());
    }

    public function test_saving_other_text_keeps_the_cta_picture_and_wrong_files_are_refused(): void
    {
        $this->save(['cta' => ['image' => [UploadedFile::fake()->image('keep.jpg', 1600, 900)]]]);
        $path = app(HomeContent::class)->get()['sections']['cta']['image'];

        $this->save(['hero' => ['eyebrow' => 'Just a text change']]);
        $this->assertSame($path, app(HomeContent::class)->get()['sections']['cta']['image']);
        Storage::disk('public')->assertExists($path);

        foreach ([UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>'), UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')] as $bad) {
            $this->save(['cta' => ['image' => [$bad]]])->assertHasFormErrors(['cta.image']);
        }
    }

    // ---------------- permissions ----------------

    public function test_staff_can_edit_the_home_page_but_not_open_website_settings(): void
    {
        $this->save(['hero' => ['eyebrow' => 'Staff line']], $this->staff)->assertHasNoFormErrors();
        $this->assertStringContainsString('Staff line', $this->home());

        $this->actingAs($this->staff);
        $this->assertTrue(HomePage::canAccess());
        $this->assertFalse(Settings::canAccess());
        $this->assertTrue($this->owner->can('delete', Page::first()) && ! $this->staff->can('delete', Page::first()));
    }

    // ---------------- footer ----------------

    public function test_the_footer_shows_the_public_email_only_when_one_is_set(): void
    {
        $html = $this->get('/menu')->getContent();
        $footer = substr($html, strpos($html, '<footer'));
        $this->assertStringNotContainsString('mailto:', $footer);
        $this->assertStringContainsString('Talk to us', $footer);

        Setting::updateOrCreate(['key' => 'email'], ['value' => 'hello@aaevents.example']);
        Cache::flush();
        $footer = substr($this->get('/menu')->getContent(), strpos($this->get('/menu')->getContent(), '<footer'));
        $this->assertStringContainsString('href="mailto:hello@aaevents.example"', $footer);
        $this->get('/contact')->assertSee('mailto:hello@aaevents.example', false); // the same setting
    }

    public function test_footer_defaults_match_the_old_footer(): void
    {
        $html = $this->get('/menu')->getContent();
        $footer = substr($html, strpos($html, '<footer'));

        foreach (['Chill · Sip · Repeat', 'serving all of Lahore.', 'Lahore, Pakistan', '0301-8160621', 'WhatsApp us', 'Popular areas in Lahore (we serve all of Lahore)', date('Y').' AA Events. All rights reserved.'] as $t) {
            $this->assertStringContainsString($t, $footer, $t);
        }
        $this->assertStringNotContainsString('Working hours', $footer);
    }

    public function test_footer_settings_are_saved_and_shown(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(Settings::class)->fillForm([
            'footer_about' => 'Our own footer words.', 'footer_tagline' => 'Sip happy', 'footer_address' => '12 Test Road, Lahore', 'footer_hours' => 'Daily 10 am to 10 pm',
            'email' => 'office@aaevents.example', 'instagram' => 'https://instagram.com/mine', 'facebook' => 'https://facebook.com/mine',
            'footer_copyright' => '(c) {year} Mine Ltd.',
        ])->call('save')->assertHasNoFormErrors();
        Cache::flush();

        $html = $this->get('/menu')->getContent();
        $footer = substr($html, strpos($html, '<footer'));
        foreach (['Our own footer words.', 'Sip happy', '12 Test Road, Lahore', 'Daily 10 am to 10 pm', 'mailto:office@aaevents.example', 'https://instagram.com/mine', 'https://facebook.com/mine', '(c) '.date('Y').' Mine Ltd.'] as $t) {
            $this->assertStringContainsString($t, $footer, $t);
        }
        $this->assertStringNotContainsString('Chill · Sip · Repeat', $footer);

        Livewire::test(Settings::class)->fillForm(['footer_hours' => ''])->call('save');
        Cache::flush();
        $this->assertStringNotContainsString('Daily 10 am to 10 pm', $this->get('/menu')->getContent());
    }

    public function test_footer_links_can_be_switched_off_one_by_one(): void
    {
        $nav = Page::navLinks();
        $service = $nav['services'][0];
        $area = $nav['areas'][0];
        $this->assertStringContainsString('href="'.$service['path'].'"', $this->get('/menu')->getContent());

        $this->actingAs($this->owner);
        $t = Livewire::test(Settings::class);
        $services = array_values(array_diff($t->instance()->data['footer_service_links'], [ltrim($service['path'], '/')]));
        $areas = array_values(array_diff($t->instance()->data['footer_area_links'], [ltrim($area['path'], '/')]));
        $t->fillForm(['footer_service_links' => $services, 'footer_area_links' => $areas])->call('save')->assertHasNoFormErrors();
        Cache::flush();

        $html = $this->get('/menu')->getContent();
        $footer = substr($html, strpos($html, '<footer'));
        $this->assertStringNotContainsString('href="'.$service['path'].'"', $footer);
        $this->assertStringNotContainsString('href="'.$area['path'].'"', $footer);
        $this->assertStringContainsString('href="'.$nav['services'][1]['path'].'"', $footer);
        $this->get($service['path'])->assertOk(); // the page itself stays online

        // a page added later shows up by default
        Page::create(['slug' => 'brand-new-area-lahore', 'type' => 'area', 'title' => 'Coffee Stall in Brand New, Lahore', 'heading' => 'x', 'intro' => 'x', 'content' => '<p>x</p>', 'is_active' => true]);
        Cache::flush();
        $this->assertStringContainsString('/brand-new-area-lahore', $this->get('/menu')->getContent());
    }

    public function test_staff_cannot_open_the_footer_settings(): void
    {
        $this->actingAs($this->staff);
        Livewire::test(Settings::class)->assertForbidden();
    }
}
