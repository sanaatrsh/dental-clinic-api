<?php

namespace App\Enums;

enum PlanStepStatus: string
{
    case Pending = 'pending';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قادمة',
            self::Done => 'مكتملة',
            self::Cancelled => 'ملغية',
        };
    }
}
