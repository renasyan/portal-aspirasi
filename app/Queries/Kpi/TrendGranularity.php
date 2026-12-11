<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use Carbon\CarbonImmutable;

/**
 * Time unit for trend charts (KPI-02, KPI-06), chosen from the length of the filter period.
 */
enum TrendGranularity: string
{
    case Hour = 'hour';
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';

    public static function forPeriod(CarbonImmutable $from, CarbonImmutable $to): self
    {
        $days = $from->diffInDays($to);

        return match (true) {
            $days <= 1 => self::Hour,
            $days <= 31 => self::Day,
            $days <= 92 => self::Week,
            default => self::Month,
        };
    }

    /**
     * Bucket key built from the wall-clock value, so it stays identical for
     * dates read from the database and dates generated from the filter.
     */
    public function keyFor(CarbonImmutable $moment): string
    {
        return match ($this) {
            self::Hour => $moment->format('Y-m-d H'),
            self::Day => $moment->format('Y-m-d'),
            self::Week => $moment->format('o-\WW'),
            self::Month => $moment->format('Y-m'),
        };
    }

    public function startOf(CarbonImmutable $moment): CarbonImmutable
    {
        return match ($this) {
            self::Hour => $moment->startOfHour(),
            self::Day => $moment->startOfDay(),
            self::Week => $moment->startOfWeek(CarbonImmutable::MONDAY),
            self::Month => $moment->startOfMonth(),
        };
    }

    public function next(CarbonImmutable $moment): CarbonImmutable
    {
        return match ($this) {
            self::Hour => $moment->addHour(),
            self::Day => $moment->addDay(),
            self::Week => $moment->addWeek(),
            self::Month => $moment->addMonthNoOverflow(),
        };
    }
}
