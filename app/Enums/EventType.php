<?php

namespace App\Enums;

enum EventType: string
{
    case Wedding = 'wedding';
    case Mehndi = 'mehndi';
    case Barat = 'barat';
    case Walima = 'walima';
    case Engagement = 'engagement';
    case Birthday = 'birthday';
    case Corporate = 'corporate';
    case University = 'university';
    case BabyShower = 'baby-shower';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Wedding',
            self::Mehndi => 'Mehndi',
            self::Barat => 'Barat',
            self::Walima => 'Walima',
            self::Engagement => 'Engagement',
            self::Birthday => 'Birthday',
            self::Corporate => 'Corporate Event',
            self::University => 'University / College Event',
            self::BabyShower => 'Baby Shower',
            self::Other => 'Other',
        };
    }

    /** value => label, for selects and filters. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
