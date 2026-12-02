<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    /** sitemap.xml: public pages only (never the control panel, booking confirmations or placeholder pages). */
    public function sitemap()
    {
        $xml = Cache::remember(Page::SITEMAP_CACHE_KEY, 3600, function () {
            $map = Sitemap::create();
            $add = fn (string $url, float $priority, string $freq, $lastmod = null) => $map->add(
                Url::create($url)->setPriority($priority)->setChangeFrequency($freq)->setLastModificationDate($lastmod ?? now())
            );

            $add(Seo::absolute(), 1.0, Url::CHANGE_FREQUENCY_WEEKLY);
            $add(Seo::absolute('menu'), 0.9, Url::CHANGE_FREQUENCY_WEEKLY);
            $add(Seo::absolute('book-now'), 0.9, Url::CHANGE_FREQUENCY_MONTHLY);

            foreach (Page::seoPublic()->orderBy('type')->orderBy('slug')->get() as $page) {
                $add($page->url(), $page->type === 'landing' ? 0.8 : 0.7, Url::CHANGE_FREQUENCY_MONTHLY, $page->updated_at);
            }

            $about = Page::where('slug', 'about')->active()->first();
            $add(Seo::absolute('about'), 0.6, Url::CHANGE_FREQUENCY_MONTHLY, $about?->updated_at);
            $add(Seo::absolute('gallery'), 0.6, Url::CHANGE_FREQUENCY_WEEKLY);
            $add(Seo::absolute('contact'), 0.6, Url::CHANGE_FREQUENCY_MONTHLY);
            $add(Seo::absolute('terms'), 0.3, Url::CHANGE_FREQUENCY_YEARLY);
            if (Page::where('slug', 'privacy-policy')->active()->exists()) {
                $add(Seo::absolute('privacy-policy'), 0.2, Url::CHANGE_FREQUENCY_YEARLY);
            }

            return $map->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** robots.txt is generated so the admin path always matches ADMIN_PATH and the sitemap link uses the live domain. */
    public function robots()
    {
        $admin = '/'.trim(config('app.admin_path'), '/');

        $body = "User-agent: *\nAllow: /\n"
            ."Disallow: {$admin}\nDisallow: {$admin}/\nDisallow: /booking/\nDisallow: /livewire\n\n"
            .'Sitemap: '.Seo::absolute('sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
