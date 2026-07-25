<?php

namespace App\Enums;

enum HealthStatus: string
{
    case Healthy = 'healthy';
    case Sick = 'sick';

    public function label(): string
    {
        return match ($this) {
            self::Healthy => 'سليم',
            self::Sick => 'مريض',
        };
    }
}
