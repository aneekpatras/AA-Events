<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Reads site settings (phone, WhatsApp, social links, hero text...) from the `settings` table,
 * falling back to config/aa.php. One cached query per request cycle; cache is cleared when a setting is saved.
 */
class SettingsService
{
    public const CACHE_KEY = 'site_settings';

    private ?array $all = null;

    public function all(): array
    {
        if ($this->all === null) {
            try {
                $this->all = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
            } catch (Throwable) {
                $this->all = []; // database not ready yet (e.g. during first install)
            }
        }

        return $this->all;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? config("aa.$key", $default) : $value;
    }

    // Convenience accessors used all over the views.
    public function phone(): string { return $this->get('phone', ''); }
    public function whatsapp(): string { return preg_replace('/\D+/', '', $this->get('whatsapp', '')); }
    public function minCups(): int { return (int) $this->get('min_cups', 10); }

    public function minLeadDays(): int { return max(0, (int) $this->get('min_lead_days', 2)); }

    /** Max non-cancelled bookings per date; null = unlimited. */
    public function maxBookingsPerDay(): ?int
    {
        $v = $this->get('max_bookings_per_day');

        return ($v === null || $v === '' || (int) $v <= 0) ? null : (int) $v;
    }

    public function cancellationPolicy(): string { return (string) $this->get('cancellation_policy', ''); }
    public function advancePaymentPolicy(): string { return (string) $this->get('advance_payment_policy', ''); }

    /** Public contact email (may be empty: then it is simply not shown). */
    public function email(): ?string { return $this->get('email') ?: null; }

    /** Private inbox for booking / contact alerts: Settings first, then ADMIN_NOTIFICATION_EMAIL in .env. */
    public function notificationEmail(): ?string
    {
        return $this->get('notification_email') ?: config('aa.notify_email') ?: null;
    }

    /**
     * Optional Google Maps embed. Accepts either the bare URL or the whole <iframe ...> code that
     * Google gives you, and only ever returns an https://www.google.com/maps/embed URL (or null).
     */
    public function mapEmbedUrl(): ?string
    {
        $value = (string) $this->get('map_embed_url', '');

        if (preg_match('/src=["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }

        $value = trim(html_entity_decode($value));

        return str_starts_with($value, 'https://www.google.com/maps/embed') ? $value : null;
    }

    // ---------- Quick enquiry popup ----------

    private function flag(string $key): bool { return (string) ($this->all()[$key] ?? '1') !== '0'; }
    public function qeButton(): bool { return $this->flag('qe_button'); }
    public function qeAuto(): bool { return $this->flag('qe_auto'); }
    public function qeSound(): bool { return $this->flag('qe_sound'); }
    public function qeDelay(): int { return min(60, max(5, (int) (($this->all()['qe_delay'] ?? '') ?: 12))); }
    public function qeTitle(): string { return trim((string) ($this->all()['qe_title'] ?? '')) ?: 'Quick enquiry'; }
    public function qeIntro(): string { return trim((string) ($this->all()['qe_intro'] ?? '')) ?: 'Leave your number and we will call you.'; }

    // ---------- Footer ----------

    public function footerAbout(): string { return (string) $this->get('footer_about', ''); }
    public function footerTagline(): string { return (string) $this->get('footer_tagline', ''); }
    public function footerAddress(): string { return (string) $this->get('footer_address', ''); }
    public function footerHours(): string { return trim((string) ($this->all()['footer_hours'] ?? '')); }
    public function footerCopyright(): string { return str_replace('{year}', date('Y'), (string) $this->get('footer_copyright', '')); }

    /** Page slugs the owner switched off in the footer. */
    public function footerHiddenLinks(): array
    {
        $raw = $this->all()['footer_hidden_links'] ?? '';

        return is_string($raw) && $raw !== '' ? array_values((array) json_decode($raw, true)) : [];
    }

    // ---------- Advance payment ----------

    /** Advance percentage: 30 to 100 (never below 30). */
    public function advancePercent(): int { return min(100, max(30, (int) $this->get('advance_percent', 30))); }
    public function advanceRounded(): bool { return (string) $this->get('advance_round', '1') === '1'; }
    public function refundDays(): int { return max(0, (int) $this->get('refund_days', 7)); }

    /** Refund sentence with {days} filled in. */
    public function refundText(): string
    {
        return str_replace('{days}', (string) $this->refundDays(), (string) $this->get('refund_text', ''));
    }

    /** Note under the advance box, with {x} replaced by the percentage. */
    public function advanceNote(?int $percent = null): string
    {
        return str_replace('{x}', (string) ($percent ?? $this->advancePercent()), (string) $this->get('advance_note', ''));
    }

    public function payIntro(): string { return (string) $this->get('pay_intro', ''); }
    public function estimateNote(): string { return (string) $this->get('estimate_note', ''); }

    /** @return array{amount:int, percent:int, remaining:int} advance for an estimated total (rounded UP to Rs. 100 when switched on). */
    public function advanceFor(int $total): array
    {
        $percent = $this->advancePercent();
        $amount = (int) ceil($total * $percent / 100);
        if ($this->advanceRounded()) {
            $amount = (int) (ceil($amount / 100) * 100);
        }
        $amount = min($amount, $total);

        return ['amount' => $amount, 'percent' => $percent, 'remaining' => $total - $amount];
    }

    // ---------- Home page video ----------

    public function heroVideoEnabled(): bool
    {
        return (string) $this->get('hero_video_enabled', '1') === '1';
    }

    /** URL of an uploaded MP4/WebM hero video (used first), or null. */
    public function heroVideoFileUrl(): ?string
    {
        $path = (string) ($this->all()['hero_video_file'] ?? '');

        return ($this->heroVideoEnabled() && $path !== '' && preg_match('/\.(mp4|webm)$/i', $path)) ? asset('storage/'.$path) : null;
    }

    public function heroVideoFileMime(): string
    {
        return str_ends_with(strtolower((string) ($this->all()['hero_video_file'] ?? '')), '.webm') ? 'video/webm' : 'video/mp4';
    }

    /** 11-character YouTube ID from the saved link, or null if the video is off, the link is invalid or a video file is uploaded. */
    public function heroVideoId(): ?string
    {
        if (! $this->heroVideoEnabled() || $this->heroVideoFileUrl()) {
            return null; // off, or the uploaded file is used instead
        }

        return \App\Support\YouTube::extractId((string) $this->get('hero_video_url'));
    }

    /** URL of the uploaded poster, or null (then the hero is a plain dark background, so there is no visual jump). */
    public function heroPosterUploaded(): ?string
    {
        $path = (string) ($this->all()['hero_poster'] ?? '');

        return $path !== '' ? asset('storage/'.$path) : null;
    }

    /** Poster image shown first (and always, if the video cannot play). */
    public function heroPosterUrl(): string
    {
        $path = (string) ($this->all()['hero_poster'] ?? '');

        return $path !== '' ? asset('storage/'.$path) : asset('images/placeholders/placeholder-hero-poster.svg');
    }

    // ---------- Website colours ----------

    /** The four saved colours (invalid or missing values fall back to the original design colours). */
    public function colors(): array
    {
        $out = [];
        foreach (\App\Support\Colors::DEFAULTS as $name => $default) {
            $value = (string) $this->get('color_'.$name, $default);
            $out[$name] = \App\Support\Colors::isHex($value) ? strtoupper($value) : $default;
        }

        return $out;
    }

    public function color(string $name): string
    {
        return $this->colors()[$name];
    }

    public function usesCustomColors(): bool
    {
        return $this->colors() !== \App\Support\Colors::DEFAULTS;
    }

    /** Concrete hex colours (for emails): the four colours plus the softer shades the design uses. */
    public function palette(): array
    {
        $c = $this->colors();

        return $c + [
            'primary_dark' => \App\Support\Colors::mix($c['primary'], '#000000', 0.78),
            'accent_dark' => \App\Support\Colors::mix($c['accent'], '#000000', 0.62),
            'background_deep' => \App\Support\Colors::mix($c['background'], $c['accent'], 0.86),
            'line' => \App\Support\Colors::mix($c['background'], $c['dark'], 0.9),
            'muted' => \App\Support\Colors::mix($c['dark'], $c['background'], 0.72),
        ];
    }

    /**
     * CSS that re-defines the site colour variables. Empty when the original colours are in use,
     * so the compiled stylesheet's own values apply untouched.
     */
    public function themeCss(): string
    {
        if (! $this->usesCustomColors()) {
            return '';
        }

        $c = $this->colors();

        return ':root{'
            ."--color-maroon:{$c['primary']};--color-gold:{$c['accent']};--color-cream:{$c['background']};--color-coffee:{$c['dark']};"
            .'--color-maroon-dark:color-mix(in srgb,var(--color-maroon) 78%,#000);'
            .'--color-gold-dark:color-mix(in srgb,var(--color-gold) 62%,#000);'
            .'--color-cream-deep:color-mix(in srgb,var(--color-cream) 86%,var(--color-gold));'
            .'--color-coffee-soft:color-mix(in srgb,var(--color-coffee) 86%,var(--color-cream));'
            .'}';
    }

    public function whatsappUrl(?string $message = null): string
    {
        $url = 'https://wa.me/'.$this->whatsapp();

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
