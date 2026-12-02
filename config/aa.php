<?php

/**
 * AA Events business defaults. Most of these are editable later in the admin
 * panel (Settings); these values are the fallback / first-run defaults.
 */
return [
    'name' => 'AA Events',
    'phone' => '0301-8160621',
    'whatsapp' => '923018160621',
    // Public contact email shown on the Contact page. Leave empty to hide it.
    'email' => env('CONTACT_EMAIL'),
    // Where new-booking and contact-form alerts are sent (private, never shown on the site).
    'notify_email' => env('ADMIN_NOTIFICATION_EMAIL'),
    'instagram' => 'https://instagram.com/',
    'facebook' => 'https://facebook.com/',
    'city' => 'Lahore',
    'min_cups' => 10,
    // Show clearly-labelled placeholder photos in the gallery until real photos are uploaded.
    // Set GALLERY_PLACEHOLDERS=false at launch to show the friendly empty state instead.
    'gallery_placeholders' => (bool) env('GALLERY_PLACEHOLDERS', true),
    // Home page hero video (YouTube). Editable in Settings > Home page video.
    'hero_video_url' => 'https://youtu.be/0jIeCAOkgcQ',
    'hero_video_enabled' => '1',
    // Website colours (Settings > Website colours). These are the original design colours.
    'color_primary' => '#6B1F2A',
    'color_accent' => '#C9A25B',
    'color_background' => '#FAF3E3',
    'color_dark' => '#2B1810',
    // Advance payment (Settings > Advance payment). Only used until the owner saves their own values.
    'advance_percent' => 30,
    'advance_round' => '1',
    'refund_days' => 7,
    'refund_text' => 'If you cancel at least {days} days before the event, the advance is refunded. Later cancellations are not refunded.',
    'advance_note' => 'The advance is {x}% of the estimated total. If the final price changes, we will adjust it with you on WhatsApp.',
    'pay_intro' => 'Send the advance to any account below, then send us the receipt on WhatsApp.',
    'estimate_note' => 'Estimate only. Final quantity and price are agreed after we talk.',
    // Footer (Settings > Footer)
    'footer_about' => 'Live coffee, chai, juice and mocktails for events, serving all of Lahore.',
    'footer_tagline' => 'Chill · Sip · Repeat',
    'footer_address' => 'Lahore, Pakistan',
    'footer_copyright' => '© {year} AA Events. All rights reserved.',
    'taglines' => [
        'Good Drinks · Great Vibes · Always',
        'Fresh Drinks Happy Moments',
        'Chill Sip Repeat',
    ],
    'areas' => [
        'DHA', 'Gulberg', 'Johar Town', 'Bahria Town', 'Model Town', 'Cantt', 'Wapda Town',
        'Defence Raya', 'Faisal Town', 'Garden Town', 'Iqbal Town', 'Township', 'Valencia Town',
        'Askari', 'Muslim Town', 'Samanabad', 'Shadman', 'Allama Iqbal Town', 'Raiwind Road',
        'Canal Road', 'Ferozepur Road',
    ],
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
    ],
];
