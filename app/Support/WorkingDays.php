<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class WorkingDays
{
    public static function isWorkingDay(CarbonInterface $date): bool
    {
        $local = self::toLocal($date);

        if (! in_array($local->dayOfWeekIso, self::workingWeekdays(), true)) {
            return false;
        }

        return ! Holiday::query()
            ->whereDate('date', $local->toDateString())
            ->exists();
    }

    public static function addWorkingDays(CarbonInterface $start, int $days): CarbonImmutable
    {
        if ($days < 0) {
            throw new InvalidArgumentException('Jumlah hari kerja harus bernilai non-negatif.');
        }

        $cursor = self::toLocal($start);

        if ($days === 0) {
            return $cursor;
        }

        $weekdays = self::workingWeekdays();
        $holidays = self::holidaySetFrom($cursor);
        $added = 0;

        while ($added < $days) {
            $cursor = $cursor->addDay();

            if (in_array($cursor->dayOfWeekIso, $weekdays, true) && ! isset($holidays[$cursor->toDateString()])) {
                $added++;
            }
        }

        return $cursor;
    }

    public static function workingDaysBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        $from = self::toLocal($start)->startOfDay();
        $to = self::toLocal($end)->startOfDay();

        if ($from->equalTo($to)) {
            return 0;
        }

        $sign = $from->lessThan($to) ? 1 : -1;
        $low = $sign === 1 ? $from : $to;
        $high = $sign === 1 ? $to : $from;

        $weekdays = self::workingWeekdays();
        $holidays = self::holidaySetBetween($low, $high);

        $count = 0;
        $cursor = $low;

        while ($cursor->lessThan($high)) {
            $cursor = $cursor->addDay();

            if (in_array($cursor->dayOfWeekIso, $weekdays, true) && ! isset($holidays[$cursor->toDateString()])) {
                $count++;
            }
        }

        return $count * $sign;
    }

    private static function toLocal(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->setTimezone(
            (string) config('aspirasi.timezone', 'Asia/Jakarta')
        );
    }

    /**
     * @return list<int>
     */
    private static function workingWeekdays(): array
    {
        return array_values(array_map(
            'intval',
            (array) config('aspirasi.sla.working_days', [1, 2, 3, 4, 5])
        ));
    }

    /**
     * @return array<string, bool>
     */
    private static function holidaySetFrom(CarbonImmutable $from): array
    {
        return Holiday::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->pluck('date')
            ->mapWithKeys(fn (mixed $date): array => [
                CarbonImmutable::parse($date)->toDateString() => true,
            ])
            ->all();
    }

    /**
     * @return array<string, bool>
     */
    private static function holidaySetBetween(CarbonImmutable $low, CarbonImmutable $high): array
    {
        return Holiday::query()
            ->whereDate('date', '>=', $low->toDateString())
            ->whereDate('date', '<=', $high->toDateString())
            ->pluck('date')
            ->mapWithKeys(fn (mixed $date): array => [
                CarbonImmutable::parse($date)->toDateString() => true,
            ])
            ->all();
    }
}
