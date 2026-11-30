<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum ScheduleInterval: string
{
    case Weekly = 'weekly';
    case BiWeekly = 'bi_weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case SemiAnnually = 'semi_annually';
    case Annually = 'annually';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Mingguan',
            self::BiWeekly => 'Dua Mingguan',
            self::Monthly => 'Bulanan',
            self::Quarterly => 'Triwulanan',
            self::SemiAnnually => 'Semesteran',
            self::Annually => 'Tahunan',
        };
    }

    public function days(): int
    {
        return match ($this) {
            self::Weekly => 7,
            self::BiWeekly => 14,
            self::Monthly => 30,
            self::Quarterly => 90,
            self::SemiAnnually => 180,
            self::Annually => 365,
        };
    }

    public function nextDateFrom(CarbonInterface $date): CarbonInterface
    {
        return match ($this) {
            self::Weekly => $date->copy()->addWeek(),
            self::BiWeekly => $date->copy()->addWeeks(2),
            self::Monthly => $date->copy()->addMonthNoOverflow(),
            self::Quarterly => $date->copy()->addMonthsNoOverflow(3),
            self::SemiAnnually => $date->copy()->addMonthsNoOverflow(6),
            self::Annually => $date->copy()->addYearNoOverflow(),
        };
    }
}
