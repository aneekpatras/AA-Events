<?php

namespace App\Support;

use App\Models\Page;

/** The About page's editable blocks, with the original text as defaults (so nothing changes until the owner edits). */
class AboutDefaults
{
    public const MAX_WHY = 6;
    public const MAX_STEPS = 5;

    public static function why(): array
    {
        return [
            ['title' => 'Made fresh, live', 'text' => 'Every cup is made in front of your guests.'],
            ['title' => 'Fits your décor', 'text' => 'A clean maroon and gold setup for weddings and events.'],
            ['title' => 'Something for everyone', 'text' => 'Coffee, chai, iced teas, juices and mocktails.'],
            ['title' => 'All of Lahore', 'text' => 'Indoor or outdoor, we arrive on time with every drink fresh.'],
        ];
    }

    public static function steps(): array
    {
        return [
            ['title' => 'Before the event', 'text' => 'We confirm drinks and details with you.'],
            ['title' => 'Setup', 'text' => 'We arrive early and set up at your venue.'],
            ['title' => 'Live service', 'text' => 'Our team makes and serves every drink fresh, with Nescafe coffee.'],
            ['title' => 'Wrap-up', 'text' => 'We pack up and leave your space tidy.'],
        ];
    }

    public static function extras(): array
    {
        return ['why' => self::why(), 'steps' => self::steps()];
    }

    /** Fill the defaults ONLY where the owner has not saved anything yet. Never overwrites edits. */
    public static function backfill(): int
    {
        $count = 0;
        foreach (Page::where('slug', 'about')->get() as $page) {
            if (empty($page->extras)) {
                $page->forceFill(['extras' => self::extras()])->saveQuietly();
                $count++;
            }
        }

        return $count;
    }
}