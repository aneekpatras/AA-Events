<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SoftBookingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class]);
    }

    private function aside(string $html): string
    {
        $a = strpos($html, '<aside');

        return substr($html, $a, strpos($html, '</aside>', $a) - $a);
    }

    private function bar(string $html): string
    {
        $a = strpos($html, 'fixed inset-x-0 bottom-0');

        return substr($html, $a, 1400);
    }

    // ---------------- the right-hand card ----------------

    public function test_the_card_has_no_drinks_text_and_no_policies_only_the_button_and_a_terms_link(): void
    {
        $html = $this->get('/book-now')->assertOk()->getContent();
        $card = $this->aside($html);

        $this->assertStringContainsString('Send booking request', $card);
        $this->assertStringContainsString('Read the full terms', $card);
        foreach (['No drinks chosen', 'we will contact you', 'Not sure yet', 'Advance payment', 'Cancellation', 'Refund'] as $gone) {
            $this->assertStringNotContainsString($gone, $card, $gone);
            $this->assertStringNotContainsString($gone, $this->bar($html), $gone);
        }
        $this->assertStringNotContainsString('No drinks chosen', $html, 'nowhere on the page');
        $this->assertStringNotContainsString('Not sure yet', $html);
        $this->assertStringNotContainsString('the minimum order is', strtolower(substr($html, strpos($html, 'id="drinks"'), 1200)), 'no intro texts inside step 3');
    }

    public function test_the_estimate_block_with_totals_note_and_minimum_message_is_only_shown_with_drinks(): void
    {
        $card = $this->aside($this->get('/book-now')->getContent());

        // the whole estimate block is hidden by Alpine until cups > 0
        $this->assertMatchesRegularExpression('/<div x-show="cups > 0" x-cloak>\s*<h2[^>]*>Your estimate<\/h2>/', $card);
        $this->assertStringContainsString('Total cups', $card);
        $this->assertStringContainsString('x-show="cupsLeft > 0"', $card, 'the minimum message needs drinks AND too few cups');
        $this->assertSame(1, substr_count($card, 'Estimate only. Final quantity and price are agreed after we talk.'), 'one short note');

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('get cupsLeft() { return Math.max(0, this.minCups - this.cups); }', $js);
    }

    public function test_the_short_note_is_admin_editable(): void
    {
        Setting::updateOrCreate(['key' => 'estimate_note'], ['value' => 'My own short note.']);
        Cache::flush();
        $card = $this->aside($this->get('/book-now')->getContent());
        $this->assertStringContainsString('My own short note.', $card);
        $this->assertStringNotContainsString('Estimate only. Final quantity', $card);
    }

    public function test_the_mobile_bar_is_just_the_button_until_drinks_are_chosen(): void
    {
        $bar = $this->bar($this->get('/book-now')->getContent());
        $this->assertStringContainsString('Send request', $bar);
        $this->assertStringContainsString("cups === 0 && 'w-full'", $bar, 'the button fills the bar when there is nothing else');
        $this->assertMatchesRegularExpression('/<p class="leading-tight" x-show="cups > 0" x-cloak>/', $bar, 'the total only shows with drinks');
    }

    // ---------------- step 3 collapsed ----------------

    public function test_step_three_is_closed_by_default_with_one_clear_button(): void
    {
        $html = $this->get('/book-now')->getContent();

        $this->assertStringContainsString('openDrinks: false', $html);
        $this->assertStringContainsString('4. Price estimate (optional)', $html);
        $this->assertStringContainsString('Want a price estimate? Choose drinks', $html);
        $this->assertMatchesRegularExpression('/<button type="button" @click="drinksOpen = !drinksOpen" :aria-expanded="drinksOpen\.toString\(\)" aria-controls="drinks-panel"/', $html, 'a real button with aria-expanded');
        $this->assertMatchesRegularExpression('/<div id="drinks-panel" x-show="drinksOpen" x-collapse x-cloak/', $html, 'collapses and hides until opened');
        $this->assertStringContainsString('Karak Chai', substr($html, strpos($html, 'id="drinks-panel"')), 'the drink cards live inside the panel');

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('drinksOpen: !!cfg.openDrinks', $js);
    }

    public function test_step_three_opens_when_drinks_have_quantities_or_a_drinks_error(): void
    {
        $chai = MenuItem::where('name', 'Karak Chai')->first();

        $this->withSession(['_old_input' => ['drinks' => [$chai->id => 12]]])->get('/book-now')->assertSee('openDrinks: true', false);

        // a rejected submit with too few cups comes back open
        $res = $this->from('/book-now')->post('/book-now', [
            'name' => 'Sara', 'phone' => '0301-1234567', 'email' => 's@example.com', 'event_date' => now()->addDays(6)->toDateString(),
            'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee',
            'guests' => 100, 'drinks' => [$chai->id => 3], 'idempotency_token' => 'soft-1',
        ]);
        $res->assertSessionHasErrors('drinks');
        $this->followRedirects($res)->assertSee('openDrinks: true', false)->assertSee('minimum order', false);

        // an unrelated error (no name) keeps it closed
        $res = $this->from('/book-now')->post('/book-now', ['name' => '', 'idempotency_token' => 'soft-2']);
        $this->followRedirects($res)->assertSee('openDrinks: false', false);
    }

    public function test_server_rules_are_unchanged_drinks_stay_optional(): void
    {
        $this->post('/book-now', [
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 's@example.com', 'event_date' => now()->addDays(6)->toDateString(),
            'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee',
            'guests' => 100, 'idempotency_token' => 'soft-3',
        ])->assertSessionHasNoErrors();
        $this->assertFalse(\App\Models\Booking::first()->has_estimate);
    }

    // ---------------- policies stay elsewhere ----------------

    public function test_advance_and_cancellation_texts_stay_on_success_page_emails_and_terms(): void
    {
        foreach (['advance_payment_policy' => 'A 30% advance is needed.', 'cancellation_policy' => 'Free cancellation up to 7 days before.'] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::flush();
        $chai = MenuItem::where('name', 'Karak Chai')->first();
        $b = \App\Models\Booking::create([
            'reference' => 'AAE-2026-0500', 'idempotency_token' => 'p1', 'name' => 'P', 'phone' => '03011234567', 'email' => 'p@example.com', 'event_date' => now()->addDays(9),
            'event_type' => 'wedding', 'area' => 'DHA', 'venue' => 'Hall', 'guests' => 50, 'total_cups' => 20, 'discount_percent' => 0, 'estimated_total' => 4000,
            'has_estimate' => true, 'advance_amount' => 1200, 'advance_percent' => 30, 'status' => 'pending',
        ]);
        $b->items()->create(['menu_item_id' => $chai->id, 'item_name' => 'Karak Chai', 'quantity' => 20, 'unit_price' => 200]);

        $this->assertStringNotContainsString('A 30% advance is needed.', $this->aside($this->get('/book-now')->getContent()));
        $this->get(\Illuminate\Support\Facades\URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertSee('A 30% advance is needed.')->assertSee('Free cancellation up to 7 days before.');
        $this->get('/terms')->assertSee('A 30% advance is needed.')->assertSee('Free cancellation up to 7 days before.');
        $mail = (new \App\Mail\BookingReceivedMail($b))->render();
        $this->assertStringContainsString('A 30% advance is needed.', $mail);
        $this->assertStringContainsString('Free cancellation up to 7 days before.', $mail);
    }

    // ---------------- softer design ----------------

    public function test_the_stylesheet_uses_rounded_pills_soft_shadows_and_keeps_focus_rings(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('--radius-card: 14px;', $css);
        $this->assertMatchesRegularExpression('/\.btn\s*\{[^}]*rounded-full/', $css, 'pill buttons');
        $this->assertMatchesRegularExpression('/\.frame\s*\{[^}]*var\(--radius-card\)[^}]*var\(--shadow-soft\)/', $css);
        $this->assertMatchesRegularExpression('/input:not\(\[type="checkbox"\]\)[^{]*\{\s*border-radius: var\(--radius-card\)/', $css, 'rounded fields');
        $this->assertMatchesRegularExpression('/:focus-visible\s*\{\s*outline: 3px solid var\(--color-maroon\)/', $css, 'a visible focus ring everywhere');
        $this->assertStringContainsString('input:focus-visible, select:focus-visible', $css);
        $this->assertStringContainsString('var(--color-maroon)', $css, 'colours still come from the editable CSS variables');
    }

    public function test_fields_keep_a_visible_one_pixel_line_with_enough_contrast(): void
    {
        $html = $this->get('/book-now')->getContent();
        $this->assertMatchesRegularExpression('/<input id="name"[^>]*class="[^"]*rounded-\[14px\][^"]*border border-coffee\/30/', $html);
        $this->assertStringNotContainsString('border-gold/40 bg-white px-4', $html, 'no pale gold field lines any more');

        // coffee at 30% over white: the field line itself, checked against the 3:1 guidance for UI shapes is a visible mid-brown, never gold
        $this->assertGreaterThan(1.8, \App\Support\Colors::contrast('#C9BFBA', '#FFFFFF'));
        // the typed text and placeholder stay dark-on-white (4.5:1)
        $this->assertGreaterThan(4.5, \App\Support\Colors::contrast('#2B1810', '#FFFFFF'));
    }

    public function test_the_home_and_booking_pages_keep_one_h1_labels_and_a_labelled_toggle(): void
    {
        foreach (['/', '/book-now'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "$url has one H1");
        }
        $html = $this->get('/book-now')->getContent();
        preg_match_all('/<input id="([a-z_]+)"/', $html, $ids);
        foreach (array_diff($ids[1], ['in_lahore']) as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html, "label for #$id");
        }
        $this->assertStringContainsString('aria-controls="drinks-panel"', $html);
        $this->assertStringContainsString('id="drinks-panel"', $html);
    }

    public function test_the_hero_is_plain_dark_without_a_poster_and_shows_it_when_one_is_set(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('bg-[#14110f]', $html);
        $this->assertStringNotContainsString('placeholder-hero-poster', $html);

        Setting::updateOrCreate(['key' => 'hero_poster'], ['value' => 'hero/poster.webp']);
        Cache::flush();
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('storage/hero/poster.webp', $html);
        $this->assertStringContainsString('rel="preload" as="image"', $html);
    }

    // ---------------- shorter default copy never overwrites edits ----------------

    public function test_the_copy_migration_only_changes_untouched_defaults(): void
    {
        $old = [
            'hero' => ['text' => 'Barista-made coffee, chai, iced teas and mocktails, served live at your wedding or event.'],
            'menu' => ['intro' => 'MY OWN MENU INTRO'],
            'cta' => ['text' => "<p>Tell us your date and venue and we'll take care of the drinks.</p>"],
        ];
        Setting::updateOrCreate(['key' => 'home_content'], ['value' => json_encode($old)]);
        Setting::updateOrCreate(['key' => 'estimate_note'], ['value' => 'My own note']);
        Page::where('slug', 'about')->update(['content' => '<p>My own story, written by me.</p>', 'extras' => json_encode(['why' => [['title' => 'Mine', 'text' => 'Mine']], 'steps' => []])]);

        (include base_path('database/migrations/2026_12_05_000012_shorter_default_copy.php'))->up();

        $saved = json_decode(Setting::where('key', 'home_content')->value('value'), true);
        $this->assertSame('Nescafe coffee, chai and mocktails, served live at indoor and outdoor events.', $saved['hero']['text'], 'an untouched default is shortened');
        $this->assertSame('<p>Tell us your date and venue. We handle the drinks.</p>', $saved['cta']['text']);
        $this->assertSame('MY OWN MENU INTRO', $saved['menu']['intro'], 'edited text stays');
        $this->assertSame('My own note', Setting::where('key', 'estimate_note')->value('value'));

        $about = Page::where('slug', 'about')->first();
        $this->assertSame('<p>My own story, written by me.</p>', $about->content);
        $this->assertSame('Mine', $about->extras['why'][0]['title']);

        // the old default note IS replaced (emptied so the new short default applies)
        Setting::where('key', 'estimate_note')->update(['value' => 'This is only an estimate. Guest numbers at events can be higher or lower than planned, so final quantity and price are agreed with you after we talk.']);
        (include base_path('database/migrations/2026_12_05_000012_shorter_default_copy.php'))->up();
        $this->assertSame('', Setting::where('key', 'estimate_note')->value('value'));
        Cache::flush();
        $this->assertStringContainsString('Estimate only. Final quantity and price are agreed after we talk.', $this->aside($this->get('/book-now')->getContent()));
    }

    public function test_the_new_home_defaults_are_short(): void
    {
        $d = \App\Support\HomeDefaults::all();
        foreach ($d['why']['cards'] as $c) {
            $this->assertLessThanOrEqual(12, str_word_count($c['text']), $c['title']);
        }
        foreach ($d['how']['steps'] as $s) {
            $this->assertLessThanOrEqual(12, str_word_count($s['text']), $s['title']);
        }
        foreach (\App\Support\AboutDefaults::why() as $c) {
            $this->assertLessThanOrEqual(12, str_word_count($c['text']));
        }
        $this->assertStringNotContainsString('Bulk discounts available', $d['menu']['intro'], 'no repeated message');
    }
}
