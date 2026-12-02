<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Testimonial;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SeoPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICES = [
        'coffee-stall-for-wedding-lahore', 'mehndi-coffee-stall-lahore', 'mocktail-stall-for-events-lahore',
        'chai-karak-stall-for-events-lahore', 'corporate-event-coffee-stall-lahore',
    ];
    private const AREAS = [
        'coffee-stall-dha-lahore', 'coffee-stall-gulberg-lahore', 'coffee-stall-johar-town-lahore', 'coffee-stall-bahria-town-lahore',
        'coffee-stall-model-town-lahore', 'coffee-stall-cantt-lahore', 'coffee-stall-wapda-town-lahore',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => 'https://www.aaevents.example']);
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class]);
        Cache::flush();
    }

    /** All JSON-LD blocks on a page, decoded (fails the test if any block is not valid JSON). */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $out = [];
        foreach ($m[1] as $raw) {
            $data = json_decode($raw, true);
            $this->assertNotNull($data, 'invalid JSON-LD: '.substr($raw, 0, 120));
            $this->assertSame('https://schema.org', $data['@context']);
            $out[] = $data;
        }

        return $out;
    }

    private function ofType(array $blocks, string $type): ?array
    {
        foreach ($blocks as $b) {
            if (in_array($type, (array) $b['@type'], true)) {
                return $b;
            }
        }

        return null;
    }

    // ---------------- landing + area pages ----------------

    public static function allSlugs(): array
    {
        return array_map(fn ($s) => [$s], array_merge(self::SERVICES, self::AREAS));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allSlugs')]
    public function test_each_seo_page_is_server_rendered_with_one_h1_cta_faq_breadcrumbs_and_links(string $slug): void
    {
        $html = $this->get('/'.$slug)->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'exactly one h1');
        $this->assertGreaterThanOrEqual(2, preg_match_all('/<h2[\s>]/', $html), 'real h2 sections');
        $this->assertStringContainsString(route('booking.create'), $html);
        $this->assertStringContainsString('aria-label="Breadcrumb"', $html);
        $this->assertStringContainsString('Questions about this service', $html);
        $this->assertSame(0, preg_match('/<img(?![^>]*\balt=)[^>]*>/i', $html), 'every image has alt text');
        // internal links to related pages
        $related = array_values(array_diff(array_merge(self::SERVICES, self::AREAS), [$slug]));
        $this->assertGreaterThanOrEqual(8, count(array_filter($related, fn ($s) => str_contains($html, 'href="/'.$s.'"'))));
    }

    public function test_titles_descriptions_and_headings_are_unique_across_all_seo_pages(): void
    {
        $titles = $descs = $h1s = [];
        foreach (array_merge(self::SERVICES, self::AREAS) as $slug) {
            $html = $this->get('/'.$slug)->getContent();
            preg_match('#<title>(.*?)</title>#s', $html, $t);
            preg_match('#<meta name="description" content="(.*?)">#s', $html, $d);
            preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $h);
            $titles[] = $t[1]; $descs[] = $d[1]; $h1s[] = trim(strip_tags($h[1]));
            $this->assertLessThanOrEqual(70, mb_strlen(html_entity_decode($t[1])), "$slug title length");
            $this->assertGreaterThanOrEqual(80, mb_strlen($d[1]), "$slug description length");
        }
        $this->assertCount(12, array_unique($titles));
        $this->assertCount(12, array_unique($descs));
        $this->assertCount(12, array_unique($h1s));
    }

    public function test_area_pages_have_genuinely_different_copy(): void
    {
        $sentences = [];
        foreach (self::AREAS as $slug) {
            $text = strip_tags(Page::where('slug', $slug)->value('content'));
            foreach (preg_split('/(?<=[.!?])\s+/', $text) as $s) {
                $s = mb_strtolower(trim($s));
                if (mb_strlen($s) > 25) {
                    $sentences[$s][] = $slug;
                }
            }
        }
        $dupes = array_filter($sentences, fn ($pages) => count($pages) > 1);
        $this->assertSame([], array_keys($dupes), 'no sentence may be repeated between area pages');

        foreach (['dha' => 'DHA', 'gulberg' => 'Gulberg', 'johar-town' => 'Johar Town', 'bahria-town' => 'Bahria Town', 'model-town' => 'Model Town', 'cantt' => 'Cantt', 'wapda-town' => 'Wapda Town'] as $key => $name) {
            $this->assertStringContainsString($name, Page::where('slug', "coffee-stall-{$key}-lahore")->value('content'));
        }
    }

    public function test_seed_copy_has_no_fake_numbers_awards_or_review_claims(): void
    {
        foreach (Page::whereIn('type', ['landing', 'area'])->get() as $p) {
            $text = strip_tags($p->content.' '.$p->intro.' '.json_encode($p->faqs));
            $this->assertDoesNotMatchRegularExpression('/\b(19|20)\d{2}\b/', $text, "{$p->slug}: no years");
            $this->assertDoesNotMatchRegularExpression('/\d/', $text, "{$p->slug}: no invented numbers");
            $this->assertDoesNotMatchRegularExpression('/award|best in|number one|#1|rated|5-star|five-star|years of experience|trusted by|\d+\+? (events|customers|clients)/i', $text, "{$p->slug}: no awards/claims");
        }
    }

    public function test_unknown_inactive_and_non_seo_pages_return_404(): void
    {
        $this->get('/not-a-real-page')->assertNotFound();
        Page::where('slug', self::SERVICES[0])->update(['is_active' => false]);
        $this->get('/'.self::SERVICES[0])->assertNotFound();
        Page::create(['slug' => 'secret-core-page', 'type' => 'core', 'title' => 'Secret']);
        $this->get('/secret-core-page')->assertNotFound();
    }

    public function test_custom_404_page_is_friendly_noindex_and_has_one_h1(): void
    {
        $html = $this->get('/definitely-missing')->assertNotFound()->assertSee('We could not find that page')->getContent();
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertStringContainsString('noindex', $html);
    }

    public function test_edits_in_the_admin_show_up_on_the_public_page(): void
    {
        $page = Page::where('slug', self::SERVICES[0])->first();
        $page->update([
            'meta_title' => 'My Custom Title | AA Events', 'meta_description' => 'My custom meta description that is long enough to be useful in search results.',
            'faqs' => [['question' => 'Custom question?', 'answer' => 'Custom answer.']],
        ]);

        $html = $this->get('/'.$page->slug)->getContent();
        $this->assertStringContainsString('<title>My Custom Title | AA Events</title>', $html);
        $this->assertStringContainsString('My custom meta description', $html);
        $this->assertStringContainsString('Custom question?', $html);
    }

    // ---------------- meta, canonical, social ----------------

    public function test_canonical_og_and_twitter_tags_use_the_real_domain_without_query_strings(): void
    {
        foreach (['/', '/menu', '/gallery', '/about', '/contact', '/book-now', '/'.self::AREAS[0]] as $path) {
            $html = $this->get($path.'?utm_source=test&page=2')->assertOk()->getContent();
            $expected = rtrim('https://www.aaevents.example'.($path === '/' ? '' : $path), '/').($path === '/' ? '/' : '');
            $this->assertStringContainsString('<link rel="canonical" href="'.$expected.'">', $html, "canonical for $path");
            $this->assertStringContainsString('<meta property="og:url" content="'.$expected.'">', $html);
            foreach (['og:title', 'og:description', 'og:image', 'twitter:title', 'twitter:description', 'twitter:image'] as $tag) {
                $this->assertMatchesRegularExpression('/<meta (?:property|name)="'.preg_quote($tag, '/').'" content="[^"]+"/', $html, "$tag on $path");
            }
            $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        }
    }

    public function test_every_public_page_has_one_h1_and_all_images_have_alt_text(): void
    {
        foreach (array_merge(['/', '/menu', '/gallery', '/about', '/contact', '/book-now', '/terms'], array_map(fn ($s) => '/'.$s, self::SERVICES)) as $path) {
            $html = $this->get($path)->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "$path h1 count");
            $this->assertSame(0, preg_match('/<img(?![^>]*\balt=)[^>]*>/i', $html), "$path has an image without alt");
        }
    }

    // ---------------- JSON-LD ----------------

    public function test_home_has_valid_business_and_faq_structured_data_without_reviews_for_placeholders(): void
    {
        $blocks = $this->jsonLd($this->get('/')->getContent());

        $biz = $this->ofType($blocks, 'LocalBusiness');
        $this->assertNotNull($biz);
        $this->assertContains('CateringBusiness', $biz['@type']);
        $this->assertSame('AA Events', $biz['name']);
        $this->assertSame('Lahore', $biz['areaServed']['name']);
        $this->assertSame('+923018160621', $biz['telephone']);
        $this->assertSame('PK', $biz['address']['addressCountry']);
        $this->assertArrayNotHasKey('sameAs', $biz, 'placeholder social links are not published');
        $this->assertArrayNotHasKey('review', $biz, 'sample testimonials must never become Review markup');
        $this->assertArrayNotHasKey('aggregateRating', $biz);

        $faq = $this->ofType($blocks, 'FAQPage');
        $this->assertCount(Faq::active()->count(), $faq['mainEntity']);
        $this->assertSame('Question', $faq['mainEntity'][0]['@type']);
    }

    public function test_review_markup_appears_only_for_verified_active_reviews(): void
    {
        $this->assertSame(3, Testimonial::count()); // seeded samples exist and are shown on the page...
        $this->assertStringNotContainsString('"@type":"Review"', $this->get('/')->getContent()); // ...but are not marked up

        Testimonial::where('name', 'Sample Customer A')->update(['is_verified' => true]);
        $t = Testimonial::create(['name' => 'Real Person', 'quote' => 'Genuinely lovely.', 'rating' => 5, 'is_verified' => true, 'is_active' => false]);

        $biz = $this->ofType($this->jsonLd($this->get('/')->getContent()), 'LocalBusiness');
        $this->assertCount(1, $biz['review'], 'only verified AND active reviews');
        $this->assertSame('Sample Customer A', $biz['review'][0]['author']['name']);
        $this->assertSame('5', $biz['review'][0]['reviewRating']['ratingValue']);

        // never on other pages
        $this->assertStringNotContainsString('"@type":"Review"', $this->get('/menu')->getContent());
    }

    public function test_social_links_are_published_only_when_they_are_real_profiles(): void
    {
        \App\Models\Setting::where('key', 'instagram')->update(['value' => 'https://instagram.com/aaevents.lahore']);
        \App\Services\SettingsService::flush();

        $biz = $this->ofType($this->jsonLd($this->get('/')->getContent()), 'LocalBusiness');
        $this->assertSame(['https://instagram.com/aaevents.lahore'], $biz['sameAs']);
    }

    public function test_menu_structured_data_matches_the_database_prices(): void
    {
        MenuItem::where('name', 'Karak Chai')->update(['price' => 225]);
        MenuItem::where('name', 'Espresso')->update(['is_active' => false]);

        $biz = $this->ofType($this->jsonLd($this->get('/menu')->getContent()), 'LocalBusiness');
        $items = collect($biz['hasMenu']['hasMenuSection'])->flatMap(fn ($s) => $s['hasMenuItem'])->keyBy('name');

        $this->assertSame('Menu', $biz['hasMenu']['@type']);
        $this->assertSame('225', $items['Karak Chai']['offers']['price']);
        $this->assertSame('PKR', $items['Karak Chai']['offers']['priceCurrency']);
        $this->assertArrayNotHasKey('Espresso', $items->all(), 'hidden drinks are not published');
        $this->assertCount(MenuItem::active()->count(), $items);
    }

    public function test_landing_page_has_service_faq_and_breadcrumb_schema(): void
    {
        $page = Page::where('slug', 'coffee-stall-for-wedding-lahore')->first();
        $blocks = $this->jsonLd($this->get('/'.$page->slug)->getContent());

        $service = $this->ofType($blocks, 'Service');
        $this->assertSame('https://www.aaevents.example/'.$page->slug, $service['url']);
        $this->assertSame('Lahore', $service['areaServed']['name']);
        $this->assertSame('https://www.aaevents.example/#business', $service['provider']['@id']);

        $this->assertCount(count($page->faqItems()), $this->ofType($blocks, 'FAQPage')['mainEntity']);

        $crumbs = $this->ofType($blocks, 'BreadcrumbList')['itemListElement'];
        $this->assertSame(['Home', $page->title], array_column($crumbs, 'name'));
        $this->assertSame([1, 2], array_column($crumbs, 'position'));
    }

    public function test_area_page_schema_names_the_area(): void
    {
        $blocks = $this->jsonLd($this->get('/coffee-stall-dha-lahore')->getContent());
        $this->assertSame('DHA, Lahore', $this->ofType($blocks, 'Service')['areaServed']['name']);
    }

    public function test_simple_pages_get_breadcrumb_schema_and_unknown_markup_cannot_break_out_of_the_script_tag(): void
    {
        $this->assertNotNull($this->ofType($this->jsonLd($this->get('/contact')->getContent()), 'BreadcrumbList'));

        Page::where('slug', self::SERVICES[1])->update(['faqs' => [['question' => 'Q </script><script>alert(1)</script>', 'answer' => 'A <b>bold</b> </script><img src=x onerror=alert(1)>']]]);
        $html = $this->get('/'.self::SERVICES[1])->getContent();
        $blocks = $this->jsonLd($html); // still parses
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringNotContainsString('<b>', json_encode($this->ofType($blocks, 'FAQPage')));
    }

    // ---------------- sitemap & robots ----------------

    public function test_sitemap_lists_public_pages_and_excludes_admin_and_private_pages(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));

        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml, 'sitemap is valid XML');
        $urls = array_map('strval', iterator_to_array($xml->url->loc ?? [], false));
        $urls = array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));

        foreach (array_merge(self::SERVICES, self::AREAS) as $slug) {
            $this->assertContains("https://www.aaevents.example/$slug", $urls);
        }
        foreach (['', '/menu', '/gallery', '/about', '/contact', '/book-now', '/terms'] as $p) {
            $this->assertContains(rtrim('https://www.aaevents.example'.$p, '/') ?: 'https://www.aaevents.example', array_map(fn ($u) => rtrim($u, '/'), $urls));
        }

        $all = implode("\n", $urls);
        foreach (['control-panel', '/booking/', 'confirmation', 'privacy-policy', 'verify', 'livewire', 'login'] as $bad) {
            $this->assertStringNotContainsString($bad, $all, "sitemap must not contain $bad");
        }
        $this->assertCount(count(array_unique($urls)), $urls, 'no duplicate URLs');
        $this->assertCount(7 + 12, $urls);
    }

    public function test_sitemap_drops_deactivated_pages_immediately_and_never_includes_the_admin_path_even_if_renamed(): void
    {
        $this->get('/sitemap.xml'); // warm the cache
        Page::where('slug', self::AREAS[0])->first()->update(['is_active' => false]); // saved through the model, like the admin does

        $this->assertStringNotContainsString(self::AREAS[0], $this->get('/sitemap.xml')->getContent());

        config(['app.admin_path' => 'secret-office']);
        $this->assertStringNotContainsString('secret-office', $this->get('/sitemap.xml')->getContent());
    }

    public function test_robots_txt_blocks_the_admin_and_points_to_the_sitemap(): void
    {
        $res = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString('text/plain', $res->headers->get('Content-Type'));
        $body = $res->getContent();

        $this->assertStringContainsString("User-agent: *\nAllow: /", $body);
        $this->assertStringContainsString('Disallow: /control-panel', $body);
        $this->assertStringContainsString('Disallow: /booking/', $body);
        $this->assertStringContainsString('Sitemap: https://www.aaevents.example/sitemap.xml', $body);
        $this->assertFileDoesNotExist(public_path('robots.txt'), 'a static file would hide the generated one');

        config(['app.admin_path' => 'secret-office']);
        $this->assertStringContainsString('Disallow: /secret-office', $this->get('/robots.txt')->getContent());
    }

    // ---------------- menu & footer links ----------------

    public function test_footer_and_header_link_to_services_and_areas_and_follow_edits(): void
    {
        $html = $this->get('/')->getContent();
        foreach (array_merge(self::SERVICES, self::AREAS) as $slug) {
            $this->assertStringContainsString('href="/'.$slug.'"', $html);
        }
        $this->assertStringContainsString('Our services', $html);
        $this->assertStringContainsString('Popular areas in Lahore (we serve all of Lahore)', $html);

        Page::where('slug', self::AREAS[1])->first()->update(['is_active' => false]);
        $this->assertStringNotContainsString('href="/'.self::AREAS[1].'"', $this->get('/')->getContent());
    }
}
