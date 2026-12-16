<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use App\Enums\RejectionReason;

/**
 * KPI-12 Rasio penolakan (Output · Check): Rejected ÷ submitted × 100%, plus the count per
 * official rejection reason (5 reasons, SOP Tabel 4.2 / DECISIONS D-14), most frequent first.
 */
final class Kpi12RejectionRate extends KpiQuery
{
    public const CODE = 'KPI-12';

    /**
     * @return array{
     *     total: int,
     *     rejected: int,
     *     rate: float,
     *     target: float|null,
     *     by_reason: list<array{reason: RejectionReason, label: string, count: int, percent: float}>,
     *     top_reason: RejectionReason|null,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $total = $filter->query()->count();

        /** @var array<string, int> $counts */
        $counts = $filter->query()
            ->where('status', AspirationStatus::Rejected->value)
            ->toBase()
            ->selectRaw('rejection_reason, COUNT(*) as aggregate')
            ->groupBy('rejection_reason')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) ($row->rejection_reason ?? '') => (int) $row->aggregate])
            ->all();

        $rejected = array_sum($counts);

        $byReason = collect(RejectionReason::cases())
            ->map(fn (RejectionReason $reason): array => [
                'reason' => $reason,
                'label' => $reason->label(),
                'count' => $counts[$reason->value] ?? 0,
                'percent' => $this->percent($counts[$reason->value] ?? 0, $rejected),
            ])
            // Stable sort: ties keep the official order of the reasons.
            ->sortBy([['count', 'desc']])
            ->values()
            ->all();

        return [
            'total' => $total,
            'rejected' => $rejected,
            'rate' => $this->percent($rejected, $total),
            'target' => $this->target(self::CODE),
            'by_reason' => $byReason,
            'top_reason' => $rejected === 0 ? null : $byReason[0]['reason'],
        ];
    }
}
