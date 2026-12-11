<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\Sentiment;
use Carbon\CarbonImmutable;

/**
 * KPI-06 Tren sentimen negatif: count of Negatif aspirations per time unit (Context · Act),
 * shown as an area chart, plus the change from the first to the last point.
 */
final class Kpi06NegativeTrend extends KpiQuery
{
    public const CODE = 'KPI-06';

    /**
     * @return array{
     *     granularity: TrendGranularity,
     *     points: list<array{key: string, start: CarbonImmutable, count: int}>,
     *     total: int,
     *     change_percent: float|null,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $negative = $filter->query()->where(
            fn ($query) => $query
                ->where('sentiment_corrected', Sentiment::Negatif->value)
                ->orWhere(fn ($raw) => $raw->whereNull('sentiment_corrected')->where('sentiment', Sentiment::Negatif->value))
        );

        $points = $this->bucketCounts($this->wallClockTimes($negative), $filter);

        $first = $points[0]['count'] ?? 0;
        $last = $points === [] ? 0 : $points[array_key_last($points)]['count'];

        return [
            'granularity' => $filter->granularity(),
            'points' => $points,
            'total' => array_sum(array_column($points, 'count')),
            'change_percent' => $first === 0 ? null : round(($last - $first) / $first * 100, 1),
        ];
    }
}
