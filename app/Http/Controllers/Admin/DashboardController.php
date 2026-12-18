<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\User;
use App\Support\SlaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $role = $request->user()?->primaryRole();
        $isKs = $role === Role::Ks;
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

        $followUpCount = $activeAspirations
            ->filter(fn (Aspiration $a): bool => in_array($a->status, [AspirationStatus::Approved, AspirationStatus::InProgress], true))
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

        // Top active categories (max 4)
        $topCategories = $activeAspirations
            ->filter(fn (Aspiration $a): bool => $a->category !== null)
            ->groupBy('category_id')
            ->map(fn (Collection $group): array => [
                'id' => $group->first()->category_id,
                'name' => $group->first()->category->name,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->take(4)
            ->values();

        // Active sentiment breakdown
        $activeSentiments = [
            'negatif' => $activeAspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Negatif)->count(),
            'netral' => $activeAspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Netral)->count(),
            'positif' => $activeAspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Positif)->count(),
        ];

        // Service health: SLA compliance on resolved aspirations (excluding pure appreciation per D-18)
        $resolvedAspirations = Aspiration::query()
            ->where('status', AspirationStatus::Resolved->value)
            ->where('is_appreciation', false)
            ->get(['id', 'sla_due_at', 'resolved_at']);

        $resolvedTotal = $resolvedAspirations->count();
        $resolvedOnTime = $resolvedAspirations
            ->filter(fn (Aspiration $a): bool => $a->sla_due_at !== null && $a->resolved_at !== null && $a->resolved_at->lessThanOrEqualTo($a->sla_due_at))
            ->count();
        $slaComplianceRate = $resolvedTotal > 0 ? round(($resolvedOnTime / $resolvedTotal) * 100, 1) : null;

        // Account activation summary (relevant for PJ)
        $accountSummary = null;
        if (! $isKs) {
            $submitterRoles = [Role::Siswa->value, Role::Ortu->value, Role::Guru->value];
            // whereHas instead of Spatie's role() scope: role() throws RoleDoesNotExist when a role is not seeded yet.
            $submitters = User::query()
                ->whereHas('roles', fn ($query) => $query->whereIn('name', $submitterRoles))
                ->get(['id', 'activation_status']);

            $totalSubmitters = $submitters->count();
            $activeSubmitters = $submitters->where('activation_status', ActivationStatus::Aktif)->count();
            $waitingSubmitters = $submitters->where('activation_status', ActivationStatus::MenungguAktivasi)->count();
            $inactiveSubmitters = $submitters->where('activation_status', ActivationStatus::BelumAktif)->count();

            $accountSummary = [
                'total' => $totalSubmitters,
                'aktif' => $activeSubmitters,
                'menunggu' => $waitingSubmitters,
                'belum_aktif' => $inactiveSubmitters,
                'rate' => $totalSubmitters > 0 ? round(($activeSubmitters / $totalSubmitters) * 100, 1) : 0.0,
            ];
        }

        return view('admin.beranda', [
            'isKs' => $isKs,
            'activeCount' => $activeAspirations->count(),
            'reviewCount' => $reviewCount,
            'validationCount' => $validationCount,
            'followUpCount' => $followUpCount,
            'slaAttentionCount' => $slaAttentionCount,
            'activeFilter' => $filter,
            'priorityItems' => $priorityItems,
            'topCategories' => $topCategories,
            'activeSentiments' => $activeSentiments,
            'resolvedTotal' => $resolvedTotal,
            'resolvedOnTime' => $resolvedOnTime,
            'slaComplianceRate' => $slaComplianceRate,
            'accountSummary' => $accountSummary,
        ]);
    }
}
