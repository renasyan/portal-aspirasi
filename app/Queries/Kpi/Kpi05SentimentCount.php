<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\Sentiment;

/**
 * KPI-05 Jumlah sentimen: count and share of Positif/Netral/Negatif (Context · Check).
 * Uses the effective label (PJ correction first, model label otherwise). Aspirations the
 * sentiment service has not labelled yet are reported separately as "unclassified".
 */
final class Kpi05SentimentCount extends KpiQuery
{
    public const CODE = 'KPI-05';

    /**
     * @return array{
     *     total: int,
     *     items: list<array{sentiment: Sentiment, count: int, percent: float}>,
     *     unclassified: array{count: int, percent: float},
     * }
     */
    public function get(KpiFilter $filter): array
    {
        /** @var array<string, int> $counts */
        $counts = $filter->query()
            ->toBase()
            ->selectRaw('COALESCE(sentiment_corrected, sentiment) as label, COUNT(*) as aggregate')
            ->groupByRaw('COALESCE(sentiment_corrected, sentiment)')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) ($row->label ?? '') => (int) $row->aggregate])
            ->all();

        $total = array_sum($counts);

        $items = array_map(fn (Sentiment $sentiment): array => [
            'sentiment' => $sentiment,
            'count' => $counts[$sentiment->value] ?? 0,
            'percent' => $this->percent($counts[$sentiment->value] ?? 0, $total),
        ], [Sentiment::Negatif, Sentiment::Netral, Sentiment::Positif]);

        return [
            'total' => $total,
            'items' => $items,
            'unclassified' => [
                'count' => $counts[''] ?? 0,
                'percent' => $this->percent($counts[''] ?? 0, $total),
            ],
        ];
    }
}
