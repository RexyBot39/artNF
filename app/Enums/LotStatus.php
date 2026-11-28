<?php

namespace App\Enums;

enum LotStatus: string
{
    case Sold = 'sold';
    case BoughtIn = 'bought_in';
    case Withdrawn = 'withdrawn';
    case Unknown = 'unknown';
    case Upcoming = 'upcoming';

    public function label(): string
    {
        return match ($this) {
            self::Sold => 'Sold',
            self::BoughtIn => 'Bought in',
            self::Withdrawn => 'Withdrawn',
            self::Unknown => 'Outcome unknown',
            self::Upcoming => 'Upcoming',
        };
    }
}
