<?php

namespace App\Enums;

enum Currency: string
{
    case Syp = 'SYP';
    case Usd = 'USD';
    case Eur = 'EUR';

    public function label(): string
    {
        return match ($this) {
            self::Syp => 'ل.س',
            self::Usd => '$',
            self::Eur => '€',
        };
    }
}
