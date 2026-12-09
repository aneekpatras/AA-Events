<?php

namespace App\Support;

/** The home page words exactly as they were before the editor existed. Used until the owner saves their own. */
class HomeDefaults
{
    public const MAX_WHY = 6;
    public const MAX_STEPS = 5;
    public const MAX_PHRASES = 8;

    /** Sections below the hero, in their default order. The hero always stays first. */
    public const ORDER = ['marquee', 'menu', 'why', 'how', 'gallery', 'testimonials', 'faq', 'cta'];

    public const LABELS = [
        'marquee' => 'Moving phrases strip',
        'menu' => 'Menu preview',
        'why' => 'Why AA Events',
        'how' => 'How it works',
        'gallery' => 'Gallery preview',
        'testimonials' => 'Customer reviews',
        'faq' => 'Questions & answers',
        'cta' => 'Final call to action (above the footer)',
    ];

    public static function all(): array
    {
        return [
            'hero' => [
                'eyebrow' => 'Good Drinks · Great Vibes · Always',
                'heading' => 'Live Coffee & Drinks for Your Lahore Event',
                'subtitle' => 'Fresh Drinks Happy Moments',
                'text' => 'Nescafe coffee, chai and mocktails, served live at indoor and outdoor events.',
                'button1_label' => 'Book Your Event', 'button1_link' => '/book-now',
                'button2_label' => 'View Menu', 'button2_link' => '/menu',
                'badges' => ['Anywhere in Lahore', 'Min. {min_cups} cups', 'Bulk discounts available', 'Indoor & outdoor'],
            ],
            'marquee' => ['enabled' => true, 'phrases' => config('aa.taglines')],
            'menu' => [
                'enabled' => true, 'eyebrow' => 'Our Menu', 'heading' => 'Freshly made, beautifully served',
                'intro' => '<p>Prices are per cup. <strong>Minimum order {min_cups} cups.</strong></p>',
                'count' => 0,
            ],
            'why' => [
                'enabled' => true, 'eyebrow' => 'Why AA Events', 'heading' => 'The drinks your guests will talk about', 'intro' => '',
                'cards' => [
                    ['number' => '01', 'title' => 'Nescafe coffee, live', 'text' => 'Every cup is made fresh in front of your guests.'],
                    ['number' => '02', 'title' => 'A setup that looks good', 'text' => 'A clean maroon and gold stall that suits your décor.'],
                    ['number' => '03', 'title' => 'A menu for everyone', 'text' => 'Coffee, chai, iced teas, juices and mocktails.'],
                    ['number' => '04', 'title' => 'We serve all of Lahore', 'text' => 'Indoor or outdoor, we arrive on time with every drink fresh.'],
                ],
            ],
            'how' => [
                'enabled' => true, 'eyebrow' => 'How it works', 'heading' => 'Three easy steps',
                'steps' => [
                    ['title' => 'Tell us about your event', 'text' => 'Send a request in one minute.'],
                    ['title' => 'Send your request', 'text' => 'Add your date, venue and guests.'],
                    ['title' => 'We confirm & serve', 'text' => 'We agree the details with you, then serve.'],
                ],
            ],
            'gallery' => ['enabled' => true, 'eyebrow' => 'Gallery', 'heading' => "Moments we've served", 'intro' => '', 'count' => 6],
            'testimonials' => ['enabled' => true, 'eyebrow' => 'Kind words', 'heading' => 'What our customers say'],
            'faq' => ['enabled' => true, 'eyebrow' => 'Good to know', 'heading' => 'Frequently asked questions'],
            'cta' => [
                'enabled' => true, 'eyebrow' => 'Fresh Drinks Happy Moments', 'heading' => 'Planning an event in Lahore?',
                'text' => '<p>Tell us your date and venue. We handle the drinks.</p>',
                'image' => null, 'image_w' => null, 'image_h' => null, 'overlay' => 55,
                'button1_label' => 'Book Your Event', 'button1_link' => '/book-now',
                'button2_label' => 'WhatsApp us', 'button2_link' => '', // empty = open WhatsApp
            ],
        ];
    }
}
