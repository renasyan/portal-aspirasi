<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;

/**
 * KPI-07 Menunggu verifikasi (Process · Do), per SOP Tabel 7.4 and DECISIONS D-07:
 * - number of Pending (Diterima) aspirations not yet decided by KS, split by whether PJ forwarded them;
 * - their average waiting time in working days (until now);
 * - average first response time in working days (submitted → KS decision) vs target ≤ 3.
 */
final class Kpi07AwaitingVerification extends KpiQuery
{
    public const CODE = 'KPI-07';

    /**
     * @return array{
     *     pending: int,
     *     forwarded: int,
     *     not_forwarded: int,
     *     average_waiting_days: float|null,
     *     average_first_response_days: float|null,
     *     decided: int,
     *     target: float|null,
     *     meets_target: bool|null,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $now = now();

        $pending = $filter->query()
            ->where('status', AspirationStatus::Pending->value)
            ->get(['id', 'created_at', 'forwarded_at']);

        $decided = $filter->query()
            ->whereNotNull('decided_at')
            ->get(['id', 'created_at', 'decided_at']);

        $averageWaiting = $pending->isEmpty() ? null : round(
            $pending->avg(fn (Aspiration $a): int => $this->workingDaysBetween($a->created_at, $now)),
            2,
        );

        $averageFirstResponse = $decided->isEmpty() ? null : round(
            $decided->avg(fn (Aspiration $a): int => $this->workingDaysBetween($a->created_at, $a->decided_at)),
            2,
        );

        $target = $this->target(self::CODE);
        $forwarded = $pending->whereNotNull('forwarded_at')->count();

        return [
            'pending' => $pending->count(),
            'forwarded' => $forwarded,
            'not_forwarded' => $pending->count() - $forwarded,
            'average_waiting_days' => $averageWaiting,
            'average_first_response_days' => $averageFirstResponse,
            'decided' => $decided->count(),
            'target' => $target,
            'meets_target' => $target === null || $averageFirstResponse === null ? null : $averageFirstResponse <= $target,
        ];
    }
}
