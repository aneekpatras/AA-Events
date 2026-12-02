<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SeoPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharingImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => 'https://aaevents.example']);
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class]);
    }

    private function meta(string $url, string $name): ?string
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('#<meta (?:property|name)="'.preg_quote($name, '#').'" content="([^"]*)"#', $html, $m);

        return isset($m[1]) ? html_entity_decode($m[1]) : null;
    }

    public function test_every_page_falls_back_to_the_logo_card_with_full_tags(): void
    {
        $landing = Page::where('type', 'landing')->firstOrFail()->slug;

        foreach (['/', '/menu', '/contact', '/'.$landing] as $url) {
            $img = $this->meta($url, 'og:image');
            $this->assertSame('https://aaevents.example/images/og-default.jpg', $img, $url);
            $this->assertSame($img, $this->meta($url, 'twitter:image'));
            $this->assertSame('1200', $this->meta($url, 'og:image:width'));
            $this->assertSame('630', $this->meta($url, 'og:image:height'));
            $this->assertSame('AA Events logo', $this->meta($url, 'og:image:alt'));
            $this->assertSame('summary_large_image', $this->meta($url, 'twitter:card'));
            foreach (['og:type', 'og:title', 'og:description', 'og:url', 'og:site_name'] as $tag) {
                $this->assertNotEmpty($this->meta($url, $tag), "$tag on $url");
            }
        }
    }

    public function test_the_default_files_exist_at_the_right_size(): void
    {
        foreach (['og-default.jpg', 'og-default.png'] as $f) {
            $p = public_path('images/'.$f);
            $this->assertFileExists($p);
            $this->assertLessThan(300 * 1024, filesize($p));
            $this->assertSame([1200, 630], array_slice(getimagesize($p), 0, 2));
        }
        foreach ([32, 180, 192, 512] as $s) {
            $this->assertSame([$s, $s], array_slice(getimagesize(public_path("images/icon-$s.png")), 0, 2));
        }
    }

    public function test_the_settings_picture_replaces_the_logo_everywhere(): void
    {
        Setting::updateOrCreate(['key' => 'seo_default_og_image'], ['value' => 'seo/default.jpg']);
        \Illuminate\Support\Facades\Cache::flush();

        $this->assertSame('https://aaevents.example/storage/seo/default.jpg', $this->meta('/', 'og:image'));
        $this->assertSame('https://aaevents.example/storage/seo/default.jpg', $this->meta('/menu', 'twitter:image'));
    }

    public function test_a_pages_own_picture_wins_over_the_default(): void
    {
        Setting::updateOrCreate(['key' => 'seo_default_og_image'], ['value' => 'seo/default.jpg']);
        \Illuminate\Support\Facades\Cache::flush();
        $landing = Page::where('type', 'landing')->firstOrFail();
        $landing->update(['og_image' => 'seo/own.jpg']);
        Page::where('slug', 'about')->update(['og_image' => 'seo/about.jpg']);

        $this->assertSame('https://aaevents.example/storage/seo/own.jpg', $this->meta('/'.$landing->slug, 'og:image'));
        $this->assertSame('https://aaevents.example/storage/seo/about.jpg', $this->meta('/about', 'og:image'));
        $this->assertSame('https://aaevents.example/storage/seo/default.jpg', $this->meta('/', 'og:image'));
    }

    public function test_icons_and_manifest_are_linked_and_the_logo_is_in_emails(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('rel="apple-touch-icon"', $html);
        $this->assertStringContainsString('images/icon-192.png', $html);
        $this->assertStringContainsString('site.webmanifest', $html);
        $this->assertFileExists(public_path('site.webmanifest'));
        $this->assertIsArray(json_decode(file_get_contents(public_path('site.webmanifest')), true)['icons']);

        $mail = view('emails.test')->render();
        $this->assertStringContainsString('https://aaevents.example/images/email-logo.png', $mail);
    }
}
