<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Role;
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

        $slaUrgentAll = $evaluated
            ->filter(fn (array $item): bool => $item['sla']->isNearOrOverdue())
            ->values();

        $slaOverdueAll = $evaluated
            ->filter(fn (array $item): bool => $item['sla']->isOverdue())
            ->values();

        $slaAttentionCount = $slaUrgentAll->count();
        $overdueSlaCount = $slaOverdueAll->count();
        $urgentSlaItems = $slaOverdueAll->take(6)->values();

        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $todayStart = now($timezone)->startOfDay();

        $todayCount = Aspiration::query()
            ->where('created_at', '>=', $todayStart->copy()->utc())
            ->count();

        /** @var Collection<int, array{aspiration: Aspiration, sla: SlaStatus}> $latestItems */
        $latestItems = match ($filter) {
            'review' => $evaluated
                ->filter(
                    fn (array $item): bool => $item['aspiration']->status === AspirationStatus::Pending
                        && $item['aspiration']->forwarded_at === null
                )
                ->sortByDesc(fn (array $item): int => $item['aspiration']->created_at?->getTimestamp() ?? 0)
                ->take(6)
                ->values(),
            'validation' => $evaluated
                ->filter(
                    fn (array $item): bool => $item['aspiration']->status === AspirationStatus::Pending
                        && $item['aspiration']->forwarded_at !== null
                )
                ->sortByDesc(fn (array $item): int => $item['aspiration']->created_at?->getTimestamp() ?? 0)
                ->take(6)
                ->values(),
            'sla' => $slaUrgentAll->take(6)->values(),
            default => Aspiration::query()
                ->with(['user.roles', 'category'])
                ->latest('created_at')
                ->latest('id')
                ->take(6)
                ->get()
                ->map(fn (Aspiration $aspiration): array => [
                    'aspiration' => $aspiration,
                    'sla' => SlaStatus::for($aspiration),
                ])
                ->values(),
        };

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
            $inactiveSubmitters = $submitters->where('activation_status', ActivationStatus::BelumAktif)->count();

            $accountSummary = [
                'total' => $totalSubmitters,
                'aktif' => $activeSubmitters,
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
            'overdueSlaCount' => $overdueSlaCount,
            'activeFilter' => $filter,
            'latestItems' => $latestItems,
            'urgentSlaItems' => $urgentSlaItems,
            'todayCount' => $todayCount,
            'todayStart' => $todayStart,
            'resolvedTotal' => $resolvedTotal,
            'resolvedOnTime' => $resolvedOnTime,
            'slaComplianceRate' => $slaComplianceRate,
            'accountSummary' => $accountSummary,
        ]);
    }
}
