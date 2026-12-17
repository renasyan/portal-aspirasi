<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Category;
use App\Support\SlaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function __invoke(Request $request): View
    {
        $type = (string) $request->query('type', 'all');
        $status = (string) $request->query('status', 'all');
        $categoryId = $request->integer('category') ?: null;
        $priority = (string) $request->query('priority', '');
        $slaFocus = (string) $request->query('sla', '') === 'attention';
        $search = trim((string) $request->query('q', ''));

        if (! in_array($type, ['all', 'keluhan', 'apresiasi'], true)) {
            $type = 'all';
        }

        $validStatuses = array_map(fn (AspirationStatus $s): string => $s->value, AspirationStatus::cases());
        if (! in_array($status, $validStatuses, true)) {
            $status = 'all';
        }

        $validPriorities = array_map(fn (Priority $p): string => $p->value, Priority::cases());
        if (! in_array($priority, $validPriorities, true)) {
            $priority = '';
        }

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

        $slaAttentionIds = Aspiration::query()
            ->whereIn('status', [
                AspirationStatus::Pending->value,
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
            ])
            ->get(['id', 'status', 'forwarded_at', 'sla_due_at', 'resolved_at', 'created_at'])
            ->filter(fn (Aspiration $aspiration): bool => SlaStatus::for($aspiration)->isNearOrOverdue())
            ->pluck('id')
            ->all();

        $query = Aspiration::query()
            ->with(['user.roles', 'category'])
            ->when($type === 'apresiasi', function (Builder $q): void {
                $q->where(function (Builder $inner): void {
                    $inner->where('is_appreciation', true)
                        ->orWhereRaw('COALESCE(sentiment_corrected, sentiment) = ?', [Sentiment::Positif->value]);
                });
            })
            ->when($type === 'keluhan', function (Builder $q): void {
                $q->where('is_appreciation', false)
                    ->whereRaw("COALESCE(sentiment_corrected, sentiment, '') != ?", [Sentiment::Positif->value]);
            })
            ->when($status !== 'all', fn (Builder $q): Builder => $q->where('status', $status))
            ->when($categoryId !== null, fn (Builder $q): Builder => $q->where('category_id', $categoryId))
            ->when($priority !== '', function (Builder $q) use ($priority): void {
                $q->whereRaw('COALESCE(priority, priority_suggested) = ?', [$priority]);
            })
            ->when($slaFocus, fn (Builder $q): Builder => $q->whereIn('id', $slaAttentionIds === [] ? [0] : $slaAttentionIds))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $pattern = "%{$search}%";
                $q->where(function (Builder $inner) use ($pattern): void {
                    $inner->whereLike('ticket_code', $pattern, caseSensitive: false)
                        ->orWhereLike('memo', $pattern, caseSensitive: false)
                        ->orWhereLike('location', $pattern, caseSensitive: false)
                        ->orWhereHas('user', function (Builder $userQuery) use ($pattern): void {
                            $userQuery->whereLike('name', $pattern, caseSensitive: false)
                                ->orWhereLike('username', $pattern, caseSensitive: false);
                        });
                });
            })
            ->orderByRaw("CASE COALESCE(priority, priority_suggested) WHEN 'tinggi' THEN 1 WHEN 'sedang' THEN 2 WHEN 'rendah' THEN 3 ELSE 4 END ASC")
            ->orderBy('created_at')
            ->orderBy('id');

        $aspirations = $query->paginate(15)->withQueryString();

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
            'totalCount' => $totalCount,
            'slaAttentionCount' => count($slaAttentionIds),
            'filters' => [
                'type' => $type,
                'status' => $status,
                'category' => $categoryId,
                'priority' => $priority,
                'sla' => $slaFocus,
                'q' => $search,
            ],
        ]);
    }
}
