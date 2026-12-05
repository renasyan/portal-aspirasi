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
        $granularity = $filter->granularity();

        $counts = $this->wallClockTimes($filter->query())
            ->countBy(fn (CarbonImmutable $moment): string => $granularity->keyFor($moment))
            ->all();

        $points = [];
        $window = [];

        for ($cursor = $granularity->startOf($filter->from); $cursor->lessThanOrEqualTo($filter->to); $cursor = $granularity->next($cursor)) {
            $key = $granularity->keyFor($cursor);
            $count = (int) ($counts[$key] ?? 0);

            $window[] = $count;
            if (count($window) > self::MOVING_AVERAGE_WINDOW) {
                array_shift($window);
            }

            $points[] = [
                'key' => $key,
                'start' => $cursor,
                'count' => $count,
                'moving_average' => round(array_sum($window) / count($window), 1),
            ];
        }

        $total = array_sum(array_column($points, 'count'));

        return [
            'granularity' => $granularity,
            'points' => $points,
            'total' => $total,
            'average' => $points === [] ? 0.0 : round($total / count($points), 1),
        ];
    }
}
