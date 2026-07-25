<?php

namespace App\Enums;

enum ToothState: string
{
    case Healthy = 'healthy';
    case Caries = 'caries';
    case Filled = 'filled';
    case Crown = 'crown';
    case Extracted = 'extracted';
    case Bridge = 'bridge';
    case Implant = 'implant';
    case Rct = 'rct';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Healthy => 'سليم',
            self::Caries => 'تسوس',
            self::Filled => 'حشو',
            self::Crown => 'تاج',
            self::Extracted => 'مخلوع',
            self::Bridge => 'جسر',
            self::Implant => 'زرعة',
            self::Rct => 'معالجة لبية',
            self::Missing => 'مفقود خلقياً',
        };
    }
}
