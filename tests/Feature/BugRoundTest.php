<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Services\MenuThumbnails;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugRoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
    }

    private function photo(string $path = 'menu/test-drink.jpg'): void
    {
        Storage::disk('public')->put($path, UploadedFile::fake()->image('x.jpg', 800, 800)->getContent());
    }

    public function test_saving_a_menu_item_photo_creates_192_and_384_webp_thumbnails(): void
    {
        Storage::fake('public');
        $this->photo();
        $item = MenuItem::first();
        $item->update(['image' => 'menu/test-drink.jpg']);

        Storage::disk('public')->assertExists('menu/thumbs/test-drink-192.webp');
        Storage::disk('public')->assertExists('menu/thumbs/test-drink-384.webp');
        $this->assertSame(192, getimagesizefromstring(Storage::disk('public')->get('menu/thumbs/test-drink-192.webp'))[0]);
        $this->assertSame(384, getimagesizefromstring(Storage::disk('public')->get('menu/thumbs/test-drink-384.webp'))[0]);
        $this->assertNotNull($item->thumbnail());
    }

    public function test_home_menu_uses_srcset_when_thumbnails_exist_and_the_original_when_not(): void
    {
        Storage::fake('public');
        $this->photo();
        $item = MenuItem::first();
        MenuItem::withoutEvents(fn () => $item->update(['image' => 'menu/test-drink.jpg'])); // no thumbs yet

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('storage/menu/test-drink.jpg"', $html);
        $this->assertStringNotContainsString('test-drink-192.webp', $html);

        app(MenuThumbnails::class)->generate('menu/test-drink.jpg');
        $html = $this->get('/')->getContent();
        $this->assertMatchesRegularExpression('#srcset="[^"]*test-drink-192\.webp 192w, [^"]*test-drink-384\.webp 384w" sizes="96px"[^>]*width="96" height="96" loading="lazy"#', $html);
    }

    public function test_thumbnail_command_builds_missing_thumbnails_for_existing_photos(): void
    {
        Storage::fake('public');
        $this->photo();
        MenuItem::withoutEvents(fn () => MenuItem::first()->update(['image' => 'menu/test-drink.jpg']));
        Storage::disk('public')->assertMissing('menu/thumbs/test-drink-192.webp');

        $this->artisan('aa:menu-thumbnails')->assertSuccessful();
        Storage::disk('public')->assertExists('menu/thumbs/test-drink-384.webp');
    }

    public function test_default_home_meta_description_is_155_characters_or_fewer(): void
    {
        $html = $this->get('/')->getContent();
        preg_match('#<meta name="description" content="([^"]*)"#', $html, $m);
        $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($m[1])));
        $this->assertGreaterThan(50, mb_strlen($m[1]));
    }

    public function test_mobile_menu_is_its_own_fixed_overlay_outside_the_header(): void
    {
        $html = $this->get('/')->getContent();
        $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));
        $this->assertStringNotContainsString('id="mobile-menu"', $header, 'blur on the header would trap a fixed child');
        $this->assertMatchesRegularExpression('#id="mobile-menu"[^>]*class="fixed inset-0 z-\[45\][^"]*overflow-y-auto overscroll-contain bg-maroon#', $html);
        $this->assertStringContainsString('aria-controls="mobile-menu"', $html);
        $this->assertStringContainsString(':aria-expanded="open"', $html);
        $this->assertStringContainsString('$refs.burger.focus()', $html);
    }

    public function test_footer_reserves_space_under_the_floating_buttons(): void
    {
        $this->assertStringContainsString('pb-[calc(3.5rem+1.25rem+1rem+env(safe-area-inset-bottom))]', $this->get('/')->getContent());
    }
}
