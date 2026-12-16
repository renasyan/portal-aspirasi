<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\Priority;

/**
 * KPI-08 Sebaran prioritas: count and share of Tinggi/Sedang/Rendah (Process · Do).
 * Only the final priority set by PJ counts (demo-data.md: 56 checked aspirations); aspirations
 * PJ has not checked yet are reported separately as "unset".
 */
final class Kpi08PriorityDistribution extends KpiQuery
{
    public const CODE = 'KPI-08';

    /**
     * @return array{
     *     total: int,
     *     items: list<array{priority: Priority, count: int, percent: float}>,
     *     unset: int,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        /** @var array<string, int> $counts */
        $counts = $filter->query()
            ->toBase()
            ->selectRaw('priority, COUNT(*) as aggregate')
            ->groupBy('priority')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) ($row->priority ?? '') => (int) $row->aggregate])
            ->all();

        $unset = $counts[''] ?? 0;
        $total = array_sum($counts) - $unset;

        $items = array_map(fn (Priority $priority): array => [
            'priority' => $priority,
            'count' => $counts[$priority->value] ?? 0,
            'percent' => $this->percent($counts[$priority->value] ?? 0, $total),
        ], [Priority::Tinggi, Priority::Sedang, Priority::Rendah]);

        return [
            'total' => $total,
            'items' => $items,
            'unset' => $unset,
        ];
    }
}
