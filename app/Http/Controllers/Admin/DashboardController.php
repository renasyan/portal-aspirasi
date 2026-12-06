<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Support\SlaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $role = $request->user()?->primaryRole();
        $filter = (string) $request->query('filter', 'all');

        if (! in_array($filter, ['all', 'review', 'validation', 'sla'], true)) {
            $filter = 'all';
        }

        $activeAspirations = Aspiration::query()
            ->with(['user.roles', 'category'])
            ->whereIn('status', [
                AspirationStatus::Pending->value,
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
            ])
            ->get();

        $evaluated = $activeAspirations
            ->map(fn (Aspiration $aspiration): array => [
                'aspiration' => $aspiration,
                'sla' => SlaStatus::for($aspiration),
            ])
            ->sortBy(fn (array $item): array => [
                $item['sla']->urgencySeconds,
                $item['aspiration']->created_at?->getTimestamp() ?? 0,
            ])
            ->values();

        $reviewCount = $activeAspirations
            ->filter(fn (Aspiration $a): bool => $a->status === AspirationStatus::Pending && $a->forwarded_at === null)
            ->count();

        $validationCount = $activeAspirations
            ->filter(fn (Aspiration $a): bool => $a->status === AspirationStatus::Pending && $a->forwarded_at !== null)
            ->count();

        $slaAttentionCount = $evaluated
            ->filter(fn (array $item): bool => $item['sla']->isNearOrOverdue())
            ->count();

        /** @var Collection<int, array{aspiration: Aspiration, sla: SlaStatus}> $filtered */
        $filtered = match ($filter) {
            'review' => $evaluated->filter(
                fn (array $item): bool => $item['aspiration']->status === AspirationStatus::Pending
                    && $item['aspiration']->forwarded_at === null
            ),
            'validation' => $evaluated->filter(
                fn (array $item): bool => $item['aspiration']->status === AspirationStatus::Pending
                    && $item['aspiration']->forwarded_at !== null
            ),
            'sla' => $evaluated->filter(fn (array $item): bool => $item['sla']->isNearOrOverdue()),
            default => $evaluated,
        };

        $priorityItems = $filtered->take(5)->values();

        return view('admin.beranda', [
            'isKs' => $role === Role::Ks,
            'activeCount' => $activeAspirations->count(),
            'reviewCount' => $reviewCount,
            'validationCount' => $validationCount,
            'slaAttentionCount' => $slaAttentionCount,
            'activeFilter' => $filter,
            'priorityItems' => $priorityItems,
        ]);
    }
}
