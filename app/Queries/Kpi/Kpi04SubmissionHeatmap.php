<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use Carbon\CarbonImmutable;

/**
 * KPI-04 Pola waktu pengiriman: count per weekday × hour, shown as a heatmap (Input · Do).
 * Weekdays use ISO numbers (1 = Monday … 7 = Sunday), hours 0–23 in the school's timezone.
 */
final class Kpi04SubmissionHeatmap extends KpiQuery
{
    public const CODE = 'KPI-04';

    /**
     * @return array{
     *     total: int,
     *     cells: array<int, array<int, int>>,
     *     by_day: array<int, int>,
     *     by_hour: array<int, int>,
     *     max: int,
     *     peak_day: int|null,
     *     peak_hour: int|null,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $hours = array_fill(0, 24, 0);
        $cells = array_fill(1, 7, $hours);

        $this->wallClockTimes($filter->query())->each(function (CarbonImmutable $moment) use (&$cells): void {
            $cells[$moment->dayOfWeekIso][$moment->hour]++;
        });

        $byDay = array_map('array_sum', $cells);
        $byHour = array_map(
            fn (int $hour): int => array_sum(array_column($cells, $hour)),
            array_keys($hours),
        );
        $total = array_sum($byDay);

        return [
            'total' => $total,
            'cells' => $cells,
            'by_day' => $byDay,
            'by_hour' => $byHour,
            'max' => max(array_map('max', $cells)),
            'peak_day' => $total === 0 ? null : (int) array_search(max($byDay), $byDay, true),
            'peak_hour' => $total === 0 ? null : (int) array_search(max($byHour), $byHour, true),
        ];
    }
}
