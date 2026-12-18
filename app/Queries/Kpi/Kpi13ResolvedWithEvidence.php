<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;

/**
 * KPI-13 Selesai berbukti (Output · Act): Resolved with at least one resolution evidence
 * attachment ÷ all Resolved × 100%, shown as a donut against the target (default 95%).
 * Formula per SOP Tabel 7.4 while DECISIONS D-09 is still open.
 */
final class Kpi13ResolvedWithEvidence extends KpiQuery
{
    public const CODE = 'KPI-13';

    /**
     * @return array{
     *     resolved: int,
     *     with_evidence: int,
     *     without_evidence: int,
     *     rate: float,
     *     target: float|null,
     *     meets_target: bool|null,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $resolved = fn () => $filter->query()
            ->where('status', AspirationStatus::Resolved->value)
            ->where('is_appreciation', false);

        $total = $resolved()->count();
        $withEvidence = $resolved()->whereHas('resolutionAttachments')->count();

        $rate = $this->percent($withEvidence, $total);
        $target = $this->target(self::CODE);

        return [
            'resolved' => $total,
            'with_evidence' => $withEvidence,
            'without_evidence' => $total - $withEvidence,
            'rate' => $rate,
            'target' => $target,
            'meets_target' => $target === null || $total === 0 ? null : $rate >= $target,
        ];
    }
}
