<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Models\Aspiration;
use Carbon\CarbonImmutable;

/**
 * KPI-11 Ketercapaian SLA (Output · Check/Act): Resolved within SLA ÷ all Resolved × 100%,
 * overall and per category, against the target from kpi_targets (default 85%), plus the
 * SLA table of resolved aspirations (late ones first). A resolved ticket without a due date
 * counts as not on time. Never exposes the submitter (WV-14).
 */
final class Kpi11SlaAchievement extends KpiQuery
{
    public const CODE = 'KPI-11';

    /**
     * @return array{
     *     resolved: int,
     *     on_time: int,
     *     late: int,
     *     rate: float,
     *     target: float|null,
     *     meets_target: bool|null,
     *     by_category: list<array{category_id: int, name: string, resolved: int, on_time: int, rate: float, meets_target: bool|null}>,
     *     items: list<array{
     *         id: int,
     *         ticket_code: string,
     *         category: string,
     *         priority: Priority|null,
     *         sla_due_at: CarbonImmutable|null,
     *         resolved_at: CarbonImmutable,
     *         on_time: bool,
     *         late_working_days: int,
     *     }>,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $resolved = $filter->query()
            ->where('status', AspirationStatus::Resolved->value)
            ->where('is_appreciation', false)
            ->whereNotNull('resolved_at')
            ->with('category:id,name')
            ->get(['id', 'ticket_code', 'category_id', 'priority', 'sla_due_at', 'resolved_at']);

        $target = $this->target(self::CODE);
        $meets = fn (float $rate): ?bool => $target === null ? null : $rate >= $target;

        $items = $resolved
            ->map(function (Aspiration $a): array {
                $onTime = $a->sla_due_at !== null && $a->resolved_at->lessThanOrEqualTo($a->sla_due_at);

                return [
                    'id' => $a->id,
                    'ticket_code' => $a->ticket_code,
                    'category_id' => $a->category_id,
                    'category' => $a->category->name,
                    'priority' => $a->priority,
                    'sla_due_at' => $a->sla_due_at === null ? null : CarbonImmutable::instance($a->sla_due_at),
                    'resolved_at' => CarbonImmutable::instance($a->resolved_at),
                    'on_time' => $onTime,
                    'late_working_days' => $onTime || $a->sla_due_at === null
                        ? 0
                        : max(0, $this->workingDaysBetween($a->sla_due_at, $a->resolved_at)),
                ];
            })
            ->sortBy([['on_time', 'asc'], ['late_working_days', 'desc'], ['resolved_at', 'desc']])
            ->values();

        $byCategory = $items
            ->groupBy('category_id')
            ->map(function ($group) use ($meets): array {
                $onTime = $group->where('on_time', true)->count();
                $rate = $this->percent($onTime, $group->count());

                return [
                    'category_id' => (int) $group->first()['category_id'],
                    'name' => $group->first()['category'],
                    'resolved' => $group->count(),
                    'on_time' => $onTime,
                    'rate' => $rate,
                    'meets_target' => $meets($rate),
                ];
            })
            ->sortBy([['rate', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        $onTime = $items->where('on_time', true)->count();
        $rate = $this->percent($onTime, $items->count());

        return [
            'resolved' => $items->count(),
            'on_time' => $onTime,
            'late' => $items->count() - $onTime,
            'rate' => $rate,
            'target' => $target,
            'meets_target' => $items->isEmpty() ? null : $meets($rate),
            'by_category' => $byCategory,
            'items' => $items->map(fn (array $item): array => collect($item)->except('category_id')->all())->all(),
        ];
    }
}
