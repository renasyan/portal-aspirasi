<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;

/**
 * KPI-10 Rasio penyelesaian: Resolved ÷ submitted × 100% (Output · Check), shown as a funnel
 * of the stages masuk → divalidasi → diproses → selesai.
 *
 * A stage counts every aspiration that has reached it: "divalidasi" = approved by KS
 * (Approved, InProgress, Resolved), "diproses" = InProgress or Resolved. Rejected tickets
 * leave the funnel after "masuk" and are reported by KPI-12.
 */
final class Kpi10ResolutionRate extends KpiQuery
{
    public const CODE = 'KPI-10';

    /**
     * @return array{
     *     total: int,
     *     resolved: int,
     *     rate: float,
     *     target: float|null,
     *     by_status: array<string, int>,
     *     funnel: list<array{stage: string, count: int, percent: float}>,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        /** @var array<string, int> $counts */
        $counts = $filter->query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $byStatus = [];
        foreach (AspirationStatus::cases() as $status) {
            $byStatus[$status->value] = $counts[$status->value] ?? 0;
        }

        $total = array_sum($byStatus);
        $resolved = $byStatus[AspirationStatus::Resolved->value];
        $processed = $byStatus[AspirationStatus::InProgress->value] + $resolved;
        $validated = $byStatus[AspirationStatus::Approved->value] + $processed;

        $funnel = array_map(fn (array $stage): array => [
            'stage' => $stage[0],
            'count' => $stage[1],
            'percent' => $this->percent($stage[1], $total),
        ], [
            ['masuk', $total],
            ['divalidasi', $validated],
            ['diproses', $processed],
            ['selesai', $resolved],
        ]);

        return [
            'total' => $total,
            'resolved' => $resolved,
            'rate' => $this->percent($resolved, $total),
            'target' => $this->target(self::CODE),
            'by_status' => $byStatus,
            'funnel' => $funnel,
        ];
    }
}
