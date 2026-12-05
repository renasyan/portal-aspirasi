<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use Carbon\CarbonImmutable;

/**
 * KPI-02 Tren aspirasi masuk: count per hour/day/week/month (following the period length)
 * plus the overall average and a trailing moving average (Input · Plan).
 */
final class Kpi02SubmissionTrend extends KpiQuery
{
    public const CODE = 'KPI-02';

    public const MOVING_AVERAGE_WINDOW = 3;

    /**
     * @return array{
     *     granularity: TrendGranularity,
     *     points: list<array{key: string, start: CarbonImmutable, count: int, moving_average: float}>,
     *     total: int,
     *     average: float,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $points = $this->bucketCounts($this->wallClockTimes($filter->query()), $filter);

        $window = [];
        foreach ($points as $index => $point) {
            $window[] = $point['count'];
            if (count($window) > self::MOVING_AVERAGE_WINDOW) {
                array_shift($window);
            }

            $points[$index]['moving_average'] = round(array_sum($window) / count($window), 1);
        }

        $total = array_sum(array_column($points, 'count'));

        return [
            'granularity' => $filter->granularity(),
            'points' => $points,
            'total' => $total,
            'average' => $points === [] ? 0.0 : round($total / count($points), 1),
        ];
    }
}
