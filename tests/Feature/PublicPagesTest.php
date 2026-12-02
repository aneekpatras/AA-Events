<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use App\Models\MenuItem;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class]);
    }

    public static function pages(): array
    {
        return [['/'], ['/menu'], ['/gallery'], ['/about'], ['/contact']];
    }

    #[DataProvider('pages')]
    public function test_page_loads_with_exactly_one_h1_and_a_meta_description(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "$url must have exactly one <h1>");
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{40,}"/', $html);
        $this->assertStringContainsString('<link rel="canonical"', $html);
    }

    public function test_every_page_has_a_unique_title(): void
    {
        $titles = collect(array_column(self::pages(), 0))->map(function ($url) {
            preg_match('/<title>(.*?)<\/title>/s', $this->get($url)->getContent(), $m);

            return $m[1];
        });

        $this->assertCount(5, $titles->unique());
    }

    public function test_menu_shows_database_items_prices_and_the_notes(): void
    {
        $this->get('/menu')
            ->assertOk()
            ->assertSee('Karak Chai')
            ->assertSee('Mini Margarita')
            ->assertSee('Min. order 10 cups')
            ->assertSee('Bulk discounts available')
            ->assertSee(route('booking.create'), false);
    }

    public function test_menu_hides_inactive_items_and_reflects_price_changes(): void
    {
        MenuItem::where('name', 'Espresso')->update(['is_active' => false]);
        MenuItem::where('name', 'Karak Chai')->update(['price' => 250]);

        $html = $this->get('/menu')->assertOk()->getContent();

        $this->assertStringNotContainsString('Espresso', $html);
        $this->assertStringContainsString('data-counter="250"', $html);
    }

    public function test_gallery_shows_labelled_placeholders_until_real_photos_exist(): void
    {
        config(['aa.gallery_placeholders' => true]);

        $this->get('/gallery')->assertOk()->assertSee('These are placeholder images');
    }

    public function test_gallery_shows_a_friendly_empty_state_when_placeholders_are_off(): void
    {
        config(['aa.gallery_placeholders' => false]);

        $this->get('/gallery')->assertOk()->assertSee('Photos are on their way')->assertDontSee('placeholder-gallery');
    }

    public function test_gallery_lists_uploaded_photos_with_filters(): void
    {
        config(['aa.gallery_placeholders' => true]);
        GalleryImage::create(['path' => 'gallery/a.webp', 'thumb_path' => 'gallery/a-thumb.webp', 'alt_text' => 'Mehndi coffee stall', 'event_type' => 'mehndi', 'width' => 800, 'height' => 600]);
        GalleryImage::create(['path' => 'gallery/b.webp', 'alt_text' => 'Corporate coffee bar', 'event_type' => 'corporate']);
        GalleryImage::create(['path' => 'gallery/hidden.webp', 'alt_text' => 'Hidden one', 'event_type' => 'wedding', 'is_active' => false]);

        $this->get('/gallery')->assertOk()
            ->assertSee('Mehndi coffee stall')
            ->assertSee('storage/gallery/a-thumb.webp', false)
            ->assertSee('Corporate')
            ->assertDontSee('Hidden one')
            ->assertDontSee('These are placeholder images');
    }

    public function test_about_renders_editable_story_and_marks_the_spot_to_edit(): void
    {
        $this->get('/about')->assertOk()->assertSee('EDIT ME', false)->assertSee('Lahore');
    }

    public function test_contact_page_hides_email_until_one_is_set_and_shows_lahore_only(): void
    {
        $this->get('/contact')->assertOk()->assertSee('All of Lahore')->assertSee('0301-8160621')->assertDontSee('mailto:');

        \App\Models\Setting::where('key', 'email')->update(['value' => 'hello@example.com']);
        \App\Services\SettingsService::flush();

        $this->get('/contact')->assertSee('mailto:hello@example.com', false);
    }

    public function test_map_only_accepts_google_maps_embed_urls(): void
    {
        $set = fn ($v) => tap(\App\Models\Setting::where('key', 'map_embed_url')->update(['value' => $v]), fn () => \App\Services\SettingsService::flush());

        $set('<iframe src="https://www.google.com/maps/embed?pb=abc" width="600"></iframe>');
        $this->get('/contact')->assertSee('https://www.google.com/maps/embed?pb=abc', false);

        $set('https://evil.example.com/steal');
        $this->get('/contact')->assertDontSee('evil.example.com');
    }
}
