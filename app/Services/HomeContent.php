<?php

namespace App\Services;

use App\Support\HomeDefaults;
use App\Support\Html;

/**
 * Home page content = the owner's saved edits (settings key "home_content") laid over the original text.
 * Nothing is written until the owner presses Save, and a saved value never gets overwritten by a default.
 */
class HomeContent
{
    public const KEY = 'home_content';

    public function __construct(private SettingsService $settings)
    {
    }

    public function saved(): array
    {
        $raw = $this->settings->all()[self::KEY] ?? '';

        return is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : [];
    }

    /** @return array{order: string[], sections: array<string, array>} */
    public function get(): array
    {
        $saved = $this->saved();
        $sections = [];
        foreach (HomeDefaults::all() as $key => $defaults) {
            $sections[$key] = array_replace($defaults, is_array($saved[$key] ?? null) ? $saved[$key] : []);
        }

        // Big title and subtitle keep living in the same two settings as before.
        $sections['hero']['heading'] = $this->settings->get('hero_title') ?: $sections['hero']['heading'];
        $sections['hero']['subtitle'] = $this->settings->get('hero_subtitle') ?: $sections['hero']['subtitle'];

        $order = array_values(array_unique(array_filter((array) ($saved['order'] ?? []), fn ($k) => in_array($k, HomeDefaults::ORDER, true))));
        foreach (HomeDefaults::ORDER as $k) {
            if (! in_array($k, $order, true)) {
                $order[] = $k;
            }
        }

        return ['order' => $order, 'sections' => $sections];
    }

    /** Sections to show, in order (the hero is always first). */
    public function visible(): array
    {
        $c = $this->get();

        return array_values(array_filter($c['order'], fn ($k) => (bool) ($c['sections'][$k]['enabled'] ?? true)));
    }

    /** Rich text from the panel, cleaned, with {min_cups} filled in. */
    public function rich(?string $html): string
    {
        return str_replace('{min_cups}', (string) $this->settings->minCups(), Html::clean($html));
    }

    public function plain(?string $text): string
    {
        return str_replace('{min_cups}', (string) $this->settings->minCups(), (string) $text);
    }

    /** Button / link target: a site path (/menu), a full web address, tel: or mailto:. Anything else becomes "#". */
    public function link(?string $link, string $fallback = '#'): string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return $fallback;
        }

        return self::isValidLink($link) ? $link : $fallback;
    }

    public static function isValidLink(string $link): bool
    {
        return (bool) preg_match('#^(/(?!/)[A-Za-z0-9\-._~/?=&\#%]*|https?://[^\s"<>]+|tel:\+?[0-9\- ]+|mailto:[^\s"<>]+)$#', $link);
    }
}
