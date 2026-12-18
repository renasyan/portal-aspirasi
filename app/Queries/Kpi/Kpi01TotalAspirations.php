<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

/**
 * KPI-01 Total aspirasi masuk: count of aspirations submitted in the period (Input · Plan).
 */
final class Kpi01TotalAspirations extends KpiQuery
{
    public const CODE = 'KPI-01';

    /**
     * @return array{total: int, target: float|null, average_per_month: float}
     */
    public function get(KpiFilter $filter): array
    {
        $total = $filter->query()->count();

        return [
            'total' => $total,
            'target' => $this->target(self::CODE),
            'average_per_month' => round($total / $filter->monthSpan(), 1),
        ];
    }
}
