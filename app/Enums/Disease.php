<?php

namespace App\Enums;

enum Disease: string
{
    case Diabetes = 'diabetes';
    case Heart = 'heart';
    case Pressure = 'pressure';
    case Surgery = 'surgery';
    case Allergy = 'allergy';
    case Bleeding = 'bleeding';
    case Osteoporosis = 'osteoporosis';
    case Thyroid = 'thyroid';
    case Kidney = 'kidney';
    case Liver = 'liver';
    case Asthma = 'asthma';
    case Pregnancy = 'pregnancy';
    case Cancer = 'cancer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Diabetes => 'سكري',
            self::Heart => 'قلب',
            self::Pressure => 'ضغط',
            self::Surgery => 'عمليات جراحية',
            self::Allergy => 'حساسية',
            self::Bleeding => 'نزف',
            self::Osteoporosis => 'هشاشة عظام',
            self::Thyroid => 'غدة درقية',
            self::Kidney => 'كلى',
            self::Liver => 'كبد',
            self::Asthma => 'ربو',
            self::Pregnancy => 'حمل',
            self::Cancer => 'سرطان',
            self::Other => 'أخرى',
        };
    }
}
