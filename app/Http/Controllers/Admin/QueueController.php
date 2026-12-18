<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Category;
use App\Support\SlaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function __invoke(Request $request): View
    {
        session(['admin.queue.last_url' => $request->fullUrl()]);

        $filters = $this->parseFilters($request);

        $statusCounts = Aspiration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $totalCount = array_sum($statusCounts);

        $appreciationCount = Aspiration::query()
            ->where(function (Builder $q): void {
                $q->where('is_appreciation', true)
                    ->orWhereRaw('COALESCE(sentiment_corrected, sentiment) = ?', [Sentiment::Positif->value]);
            })
            ->count();

        $complaintCount = max(0, $totalCount - $appreciationCount);

        // Compute 4 SOP-faithful summary card counts across active tickets
        $activeTickets = Aspiration::query()
            ->whereIn('status', [
                AspirationStatus::Pending->value,
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
            ])
            ->get(['id', 'status', 'forwarded_at', 'sla_due_at', 'resolved_at', 'created_at']);

        $overdueCount = 0;
        $dueSoonCount = 0;
        $reviewCount = 0;
        $validationCount = 0;

        foreach ($activeTickets as $ticket) {
            $sla = SlaStatus::for($ticket);
            if ($sla->isOverdue()) {
                $overdueCount++;
            } elseif ($sla->remainingWorkingDays !== null && $sla->remainingWorkingDays <= 2) {
                $dueSoonCount++;
            }

            if ($ticket->status === AspirationStatus::Pending && $ticket->forwarded_at === null) {
                $reviewCount++;
            } elseif ($ticket->status === AspirationStatus::Pending && $ticket->forwarded_at !== null) {
                $validationCount++;
            }
        }

        $evaluated = $this->buildEvaluatedCollection($request, $filters);

        $perPage = $filters['per_page'];
        $currentPage = max(1, (int) $request->query('page', 1));
        $pageItems = $evaluated->forPage($currentPage, $perPage)->values();

        $aspirations = new LengthAwarePaginator(
            $pageItems,
            $evaluated->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.antrean.index', [
            'aspirations' => $aspirations,
            'categories' => $categories,
            'statusCounts' => $statusCounts,
            'typeCounts' => [
                'all' => $totalCount,
                'keluhan' => $complaintCount,
                'apresiasi' => $appreciationCount,
            ],
            'summaryCards' => [
                'overdue' => $overdueCount,
                'due_soon' => $dueSoonCount,
                'review' => $reviewCount,
                'validation' => $validationCount,
            ],
            'totalCount' => $totalCount,
            'slaAttentionCount' => $overdueCount + $dueSoonCount,
            'isPj' => $request->user()?->primaryRole() === Role::Pj,
            'filters' => $filters,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $filters
     * @return Collection<int, array{aspiration: Aspiration, sla: SlaStatus}>
     */
    public function buildEvaluatedCollection(Request $request, ?array $filters = null): Collection
    {
        $filters ??= $this->parseFilters($request);
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

        $query = Aspiration::query()
            ->with(['user.roles', 'category'])
            ->when($filters['type'] === 'apresiasi', function (Builder $q): void {
                $q->where(function (Builder $inner): void {
                    $inner->where('is_appreciation', true)
                        ->orWhereRaw('COALESCE(sentiment_corrected, sentiment) = ?', [Sentiment::Positif->value]);
                });
            })
            ->when($filters['type'] === 'keluhan', function (Builder $q): void {
                $q->where('is_appreciation', false)
                    ->whereRaw("COALESCE(sentiment_corrected, sentiment, '') != ?", [Sentiment::Positif->value]);
            })
            ->when($filters['status'] !== 'all', fn (Builder $q): Builder => $q->where('status', $filters['status']))
            ->when($filters['category'] !== null, fn (Builder $q): Builder => $q->where('category_id', $filters['category']))
            ->when($filters['priority'] !== '', function (Builder $q) use ($filters): void {
                $q->whereRaw('COALESCE(priority, priority_suggested) = ?', [$filters['priority']]);
            })
            ->when($filters['quick'] === 'review', function (Builder $q): void {
                $q->where('status', AspirationStatus::Pending->value)
                    ->whereNull('forwarded_at');
            })
            ->when($filters['quick'] === 'validation', function (Builder $q): void {
                $q->where('status', AspirationStatus::Pending->value)
                    ->whereNotNull('forwarded_at');
            })
            ->when($filters['period'] !== '', function (Builder $q) use ($filters, $timezone): void {
                $now = now($timezone);
                $from = match ($filters['period']) {
                    '7d' => $now->copy()->subDays(7)->startOfDay(),
                    '30d' => $now->copy()->subDays(30)->startOfDay(),
                    'month' => $now->copy()->startOfMonth(),
                    'semester' => $now->copy()->subMonths(6)->startOfDay(),
                    default => null,
                };
                if ($from !== null) {
                    $q->where('created_at', '>=', $from->utc());
                }
            })
            ->when($filters['q'] !== '', function (Builder $q) use ($filters): void {
                $pattern = "%{$filters['q']}%";
                $q->where(function (Builder $inner) use ($pattern): void {
                    $inner->whereLike('ticket_code', $pattern, caseSensitive: false)
                        ->orWhereLike('memo', $pattern, caseSensitive: false)
                        ->orWhereLike('location', $pattern, caseSensitive: false)
                        ->orWhereHas('user', function (Builder $userQuery) use ($pattern): void {
                            $userQuery->whereLike('name', $pattern, caseSensitive: false)
                                ->orWhereLike('username', $pattern, caseSensitive: false);
                        });
                });
            });

        $evaluated = $query->get()->map(fn (Aspiration $aspiration): array => [
            'aspiration' => $aspiration,
            'sla' => SlaStatus::for($aspiration),
        ]);

        // SLA-based quick filters
        if ($filters['sla']) {
            $evaluated = $evaluated->filter(
                fn (array $item): bool => $item['aspiration']->status->isBacklog() && $item['sla']->isNearOrOverdue()
            );
        } elseif ($filters['quick'] === 'overdue') {
            $evaluated = $evaluated->filter(
                fn (array $item): bool => $item['aspiration']->status->isBacklog() && $item['sla']->isOverdue()
            );
        } elseif ($filters['quick'] === 'due_soon') {
            $evaluated = $evaluated->filter(
                fn (array $item): bool => $item['aspiration']->status->isBacklog()
                    && ! $item['sla']->isOverdue()
                    && $item['sla']->remainingWorkingDays !== null
                    && $item['sla']->remainingWorkingDays <= 2
            );
        }

        // Column sorting (default: urgency — most urgent SLA first, then priority, then oldest)
        $priorityOrder = [
            Priority::Tinggi->value => 1,
            Priority::Sedang->value => 2,
            Priority::Rendah->value => 3,
        ];
        $statusOrder = [
            AspirationStatus::Pending->value => 1,
            AspirationStatus::Approved->value => 2,
            AspirationStatus::InProgress->value => 3,
            AspirationStatus::Resolved->value => 4,
            AspirationStatus::Rejected->value => 5,
        ];

        $sort = $filters['sort'];
        $descending = $filters['dir'] === 'desc';

        $sorted = $evaluated->sortBy(
            function (array $item) use ($sort, $priorityOrder, $statusOrder): array {
                /** @var Aspiration $a */
                $a = $item['aspiration'];
                /** @var SlaStatus $sla */
                $sla = $item['sla'];
                $pRank = $priorityOrder[$a->effectivePriority()?->value ?? ''] ?? 4;
                $sRank = $statusOrder[$a->status->value] ?? 9;
                $ts = $a->created_at?->getTimestamp() ?? 0;

                return match ($sort) {
                    'priority' => [$pRank, $sla->urgencySeconds, $ts, $a->id],
                    'status' => [$sRank, $sla->urgencySeconds, $ts, $a->id],
                    'date' => [$ts, $a->id],
                    'ticket' => [$a->ticket_code, $a->id],
                    default => [$sla->urgencySeconds, $pRank, $ts, $a->id],
                };
            },
            SORT_REGULAR,
            $descending,
        );

        return $sorted->values();
    }

    /**
     * @return array{
     *     type: string,
     *     quick: string,
     *     status: string,
     *     category: int|null,
     *     priority: string,
     *     period: string,
     *     sla: bool,
     *     q: string,
     *     sort: string,
     *     dir: string,
     *     per_page: int,
     * }
     */
    private function parseFilters(Request $request): array
    {
        $type = (string) $request->query('type', 'all');
        if (! in_array($type, ['all', 'keluhan', 'apresiasi'], true)) {
            $type = 'all';
        }

        $quick = (string) $request->query('quick', '');
        if (! in_array($quick, ['', 'overdue', 'due_soon', 'review', 'validation'], true)) {
            $quick = '';
        }

        $status = (string) $request->query('status', 'all');
        $validStatuses = array_map(fn (AspirationStatus $s): string => $s->value, AspirationStatus::cases());
        if (! in_array($status, $validStatuses, true)) {
            $status = 'all';
        }

        $priority = (string) $request->query('priority', '');
        $validPriorities = array_map(fn (Priority $p): string => $p->value, Priority::cases());
        if (! in_array($priority, $validPriorities, true)) {
            $priority = '';
        }

        $period = (string) $request->query('period', '');
        if (! in_array($period, ['', '7d', '30d', 'month', 'semester'], true)) {
            $period = '';
        }

        $sort = (string) $request->query('sort', 'urgency');
        if (! in_array($sort, ['urgency', 'priority', 'status', 'date', 'ticket'], true)) {
            $sort = 'urgency';
        }

        $dir = (string) $request->query('dir', 'asc');
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'asc';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50], true)) {
            $perPage = 15;
        }

        return [
            'type' => $type,
            'quick' => $quick,
            'status' => $status,
            'category' => $request->integer('category') ?: null,
            'priority' => $priority,
            'period' => $period,
            'sla' => (string) $request->query('sla', '') === 'attention',
            'q' => trim((string) $request->query('q', '')),
            'sort' => $sort,
            'dir' => $dir,
            'per_page' => $perPage,
        ];
    }
}
