<?php

namespace App\Support;

use App\Models\MenuCategory;
use App\Models\Page;
use App\Models\Testimonial;
use App\Services\SettingsService;

/**
 * Builds the JSON-LD (structured data) arrays Google reads. Everything comes from real site data:
 * nothing is invented, and Review markup is only produced for reviews marked "real" in the admin.
 */
class StructuredData
{
    public function __construct(private SettingsService $settings)
    {
    }

    public function businessId(): string
    {
        return Seo::absolute().'#business';
    }

    /** The business itself (a catering business serving Lahore). */
    public function business(bool $withMenu = false, bool $withReviews = false): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => ['LocalBusiness', 'CateringBusiness'],
            '@id' => $this->businessId(),
            'name' => 'AA Events',
            'description' => 'Live coffee, chai, juice and mocktail stalls for indoor and outdoor weddings and events in Lahore.',
            'url' => Seo::absolute(),
            'telephone' => '+'.$this->settings->whatsapp(),
            'image' => $this->logoUrl(),
            'priceRange' => null,
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Lahore',
                'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => 'Punjab, Pakistan'],
            ],
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Lahore', 'addressRegion' => 'Punjab', 'addressCountry' => 'PK'],
            'sameAs' => $this->socialLinks(),
        ];

        if ($email = $this->settings->email()) {
            $data['email'] = $email;
        }

        if ($withMenu) {
            $data['hasMenu'] = $this->menu();
        }

        if ($withReviews && ($reviews = $this->reviews())) {
            $data['review'] = $reviews;
        }

        return $this->clean($data);
    }

    /** Menu with prices as Offers (prices are PKR per cup, straight from the database). */
    public function menu(): array
    {
        $sections = MenuCategory::active()->with(['items' => fn ($q) => $q->active()])->orderBy('sort_order')->get()
            ->filter(fn ($c) => $c->items->isNotEmpty())
            ->map(fn ($c) => $this->clean([
                '@type' => 'MenuSection',
                'name' => $c->name,
                'description' => $c->description,
                'hasMenuItem' => $c->items->map(fn ($i) => $this->clean([
                    '@type' => 'MenuItem',
                    'name' => $i->name,
                    'description' => $i->description,
                    'offers' => ['@type' => 'Offer', 'price' => (string) $i->price, 'priceCurrency' => 'PKR', 'availability' => 'https://schema.org/InStock'],
                ]))->values()->all(),
            ]))->values()->all();

        return ['@type' => 'Menu', 'name' => 'AA Events drinks menu (price per cup)', 'hasMenuSection' => $sections];
    }

    /** Only reviews the owner marked as REAL. The seeded sample reviews are never included. */
    public function reviews(): array
    {
        return Testimonial::active()->where('is_verified', true)->orderBy('sort_order')->get()
            ->map(fn ($t) => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $t->name],
                'reviewBody' => $t->quote,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string) $t->rating, 'bestRating' => '5'],
            ])->all();
    }

    public function faqPage(array $items): ?array
    {
        if (! $items) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($items)->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['answer'])],
            ])->values()->all(),
        ];
    }

    /** @param array<int, array{0:string,1:string}> $crumbs  [label, url] pairs, first is Home */
    public function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    /** A landing or area page described as a service in Lahore. */
    public function service(Page $page): array
    {
        $isArea = $page->type === 'area';

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $page->heading ?: $page->title,
            'serviceType' => 'Live coffee and drinks stall for events',
            'description' => $page->meta_description ?: $page->intro,
            'url' => $page->url(),
            'provider' => ['@id' => $this->businessId()],
            'areaServed' => ['@type' => $isArea ? 'Place' : 'City', 'name' => $isArea ? str_replace('Coffee Stall in ', '', preg_replace('/, Lahore$/', '', $page->title)).', Lahore' : 'Lahore'],
        ];
    }

    private function logoUrl(): string
    {
        return Seo::absolute('images/placeholders/placeholder-og.svg');
    }

    /** Real social profile links only (the "https://instagram.com/" placeholders are skipped). */
    private function socialLinks(): array
    {
        return collect([$this->settings->get('instagram'), $this->settings->get('facebook')])
            ->filter(fn ($u) => is_string($u) && filter_var($u, FILTER_VALIDATE_URL) && trim((string) parse_url($u, PHP_URL_PATH), '/') !== '')
            ->values()->all();
    }

    /** Drops empty values so the JSON stays tidy. */
    private function clean(array $data): array
    {
        return array_filter($data, fn ($v) => ! is_null($v) && $v !== '' && $v !== []);
    }
}
