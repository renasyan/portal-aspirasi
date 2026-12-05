<?php

declare(strict_types=1);

namespace App\Queries\Kpi;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Models\Aspiration;
use App\Models\Category;
use Carbon\CarbonImmutable;

/**
 * KPI-09 Backlog (Process · Do/Act): aspirations not yet closed with evidence or a reason
 * (Pending + Approved + InProgress), per status and per category (stacked bar), plus the
 * oldest items linking to Detail aspirasi. Never exposes the submitter (WV-14).
 */
final class Kpi09Backlog extends KpiQuery
{
    public const CODE = 'KPI-09';

    public const OLDEST_LIMIT = 10;

    /**
     * @return array{
     *     total: int,
     *     by_status: array<string, int>,
     *     by_category: list<array{category_id: int, name: string, total: int, by_status: array<string, int>}>,
     *     overdue: int,
     *     oldest: list<array{
     *         id: int,
     *         ticket_code: string,
     *         category: string,
     *         status: AspirationStatus,
     *         priority: Priority|null,
     *         submitted_at: CarbonImmutable,
     *         age_working_days: int,
     *         sla_due_at: CarbonImmutable|null,
     *         sla_remaining_working_days: int|null,
     *         is_overdue: bool,
     *         is_near_due: bool,
     *     }>,
     * }
     */
    public function get(KpiFilter $filter): array
    {
        $statuses = array_values(array_filter(AspirationStatus::cases(), fn (AspirationStatus $s): bool => $s->isBacklog()));
        $statusValues = array_map(fn (AspirationStatus $s): string => $s->value, $statuses);
        $emptyByStatus = array_fill_keys($statusValues, 0);

        $backlog = fn () => $filter->query()->whereIn('status', $statusValues);

        $rows = $backlog()
            ->toBase()
            ->selectRaw('category_id, status, COUNT(*) as aggregate')
            ->groupBy('category_id', 'status')
            ->get();

        $byStatus = $emptyByStatus;
        $byCategoryCounts = [];
        foreach ($rows as $row) {
            $byStatus[$row->status] += (int) $row->aggregate;
            $byCategoryCounts[(int) $row->category_id][$row->status] = (int) $row->aggregate;
        }

        $byCategory = Category::query()
            ->whereKey(array_keys($byCategoryCounts))
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'category_id' => $category->id,
                'name' => $category->name,
                'total' => array_sum($byCategoryCounts[$category->id]),
                'by_status' => array_merge($emptyByStatus, $byCategoryCounts[$category->id]),
            ])
            ->sortBy([['total', 'desc'], ['name', 'asc']])
            ->values()
            ->all();

        $now = now();

        $overdue = $backlog()
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', $now)
            ->count();

        $oldest = $backlog()
            ->with('category:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(self::OLDEST_LIMIT)
            ->get(['id', 'ticket_code', 'category_id', 'status', 'priority', 'priority_suggested', 'created_at', 'sla_due_at'])
            ->map(fn (Aspiration $a): array => [
                'id' => $a->id,
                'ticket_code' => $a->ticket_code,
                'category' => $a->category->name,
                'status' => $a->status,
                'priority' => $a->effectivePriority(),
                'submitted_at' => CarbonImmutable::instance($a->created_at),
                'age_working_days' => $this->workingDaysBetween($a->created_at, $now),
                'sla_due_at' => $a->sla_due_at === null ? null : CarbonImmutable::instance($a->sla_due_at),
                'sla_remaining_working_days' => $a->sla_due_at === null ? null : $this->workingDaysBetween($now, $a->sla_due_at),
                'is_overdue' => $a->sla_due_at !== null && $a->sla_due_at->lessThan($now),
                // "Mendekati SLA" = not overdue yet and at most config('aspirasi.sla.warning_days') working days left.
                'is_near_due' => $a->sla_due_at !== null
                    && ! $a->sla_due_at->lessThan($now)
                    && $this->workingDaysBetween($now, $a->sla_due_at) <= (int) config('aspirasi.sla.warning_days', 1),
            ])
            ->all();

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'by_category' => $byCategory,
            'overdue' => $overdue,
            'oldest' => $oldest,
        ];
    }
}
