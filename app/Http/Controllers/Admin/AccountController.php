<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Account\ActivateAccounts;
use App\Actions\Account\ImportUserEmails;
use App\Actions\Account\SendActivationCode;
use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateAccountsRequest;
use App\Http\Requests\Admin\ImportUserEmailsRequest;
use App\Http\Requests\Admin\SendActivationCodeRequest;
use App\Http\Requests\Admin\UpdateUserEmailRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public const ACTIVATION_TARGET_PERCENT = 75;

    public function index(Request $request): View
    {
        $statusFilter = $this->resolveStatusFilter($request->string('status')->toString());
        $roleFilter = $this->resolveRoleFilter($request->string('role')->toString());
        $search = trim($request->string('q')->toString());

        $summary = $this->buildSummary();
        $baseQuery = $this->baseSubmitterQuery($roleFilter, $search);

        $tabCounts = [
            'all' => (clone $baseQuery)->count(),
            ActivationStatus::BelumAktif->value => (clone $baseQuery)
                ->where('activation_status', ActivationStatus::BelumAktif->value)
                ->count(),
            ActivationStatus::MenungguAktivasi->value => (clone $baseQuery)
                ->where('activation_status', ActivationStatus::MenungguAktivasi->value)
                ->count(),
            ActivationStatus::Aktif->value => (clone $baseQuery)
                ->where('activation_status', ActivationStatus::Aktif->value)
                ->count(),
        ];

        $users = (clone $baseQuery)
            ->with(['roles', 'activator:id,name'])
            ->when($statusFilter !== null, fn (Builder $query) => $query->where('activation_status', $statusFilter->value))
            ->orderByRaw(
                'CASE activation_status WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END',
                [ActivationStatus::MenungguAktivasi->value, ActivationStatus::BelumAktif->value]
            )
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.accounts.index', [
            'users' => $users,
            'summary' => $summary,
            'tabCounts' => $tabCounts,
            'statusFilter' => $statusFilter?->value ?? 'all',
            'roleFilter' => $roleFilter?->value ?? 'all',
            'search' => $search,
            'targetPercent' => self::ACTIVATION_TARGET_PERCENT,
        ]);
    }

    public function import(ImportUserEmailsRequest $request, ImportUserEmails $action): RedirectResponse
    {
        $result = $action->handle($request->file('file'));

        return back()
            ->with('status', __('accounts.flash_imported', [
                'updated' => $result['updated'],
                'created' => $result['created'],
                'skipped' => $result['skipped'],
            ]))
            ->with('import_errors', $result['errors']);
    }

    public function updateEmail(UpdateUserEmailRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->primaryRole()?->isSubmitter() ?? false, 404);

        $user->forceFill([
            'email' => strtolower(trim($request->string('email')->toString())),
        ])->save();

        return back()->with('status', __('accounts.flash_email_updated', [
            'name' => $user->name,
            'username' => $user->username,
        ]));
    }

    public function sendCode(SendActivationCodeRequest $request, SendActivationCode $action): RedirectResponse
    {
        $userIds = $request->input('scope') === 'belum_aktif'
            ? $this->submitterRoleQuery()
                ->where('activation_status', ActivationStatus::BelumAktif->value)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all()
            : array_map('intval', $request->input('user_ids', []));

        $sentCount = $action->handle($userIds);

        return back()->with(
            'status',
            $sentCount > 0
                ? __('accounts.flash_codes_sent', ['count' => $sentCount])
                : __('accounts.flash_codes_none')
        );
    }

    public function activate(ActivateAccountsRequest $request, ActivateAccounts $action): RedirectResponse
    {
        $userIds = $request->input('scope') === 'menunggu_aktivasi'
            ? $this->submitterRoleQuery()
                ->where('activation_status', ActivationStatus::MenungguAktivasi->value)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all()
            : array_map('intval', $request->input('user_ids', []));

        $activatedCount = $action->handle($userIds, $request->user());

        return back()->with(
            'status',
            $activatedCount > 0
                ? __('accounts.flash_activated', ['count' => $activatedCount])
                : __('accounts.flash_activated_none')
        );
    }

    /**
     * @param  list<string>|null  $roles
     * @return Builder<User>
     */
    private function submitterRoleQuery(?array $roles = null): Builder
    {
        $targetRoles = $roles ?? Role::submitterValues();

        return User::query()->whereHas(
            'roles',
            fn (Builder $query) => $query->whereIn('name', $targetRoles)
        );
    }

    /**
     * @return Builder<User>
     */
    private function baseSubmitterQuery(?Role $roleFilter, string $search): Builder
    {
        return $this->submitterRoleQuery($roleFilter !== null ? [$roleFilter->value] : null)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('username', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('email', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('class_name', "%{$search}%", caseSensitive: false);
                });
            });
    }

    /**
     * @return array{total: int, aktif: int, menunggu: int, belum_aktif: int, rate: float, meets_target: bool, aktif_pct: float, menunggu_pct: float, belum_pct: float}
     */
    private function buildSummary(): array
    {
        $counts = $this->submitterRoleQuery()
            ->selectRaw('activation_status, COUNT(*) as aggregate')
            ->groupBy('activation_status')
            ->pluck('aggregate', 'activation_status');

        $aktif = (int) ($counts[ActivationStatus::Aktif->value] ?? 0);
        $menunggu = (int) ($counts[ActivationStatus::MenungguAktivasi->value] ?? 0);
        $belumAktif = (int) ($counts[ActivationStatus::BelumAktif->value] ?? 0);
        $total = $aktif + $menunggu + $belumAktif;
        $rate = $total > 0 ? round(($aktif / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'aktif' => $aktif,
            'menunggu' => $menunggu,
            'belum_aktif' => $belumAktif,
            'rate' => $rate,
            'meets_target' => $rate >= self::ACTIVATION_TARGET_PERCENT,
            'aktif_pct' => $total > 0 ? round(($aktif / $total) * 100, 2) : 0.0,
            'menunggu_pct' => $total > 0 ? round(($menunggu / $total) * 100, 2) : 0.0,
            'belum_pct' => $total > 0 ? round(($belumAktif / $total) * 100, 2) : 0.0,
        ];
    }

    private function resolveStatusFilter(string $status): ?ActivationStatus
    {
        return ActivationStatus::tryFrom($status);
    }

    private function resolveRoleFilter(string $role): ?Role
    {
        $parsed = Role::tryFrom($role);

        return $parsed !== null && $parsed->isSubmitter() ? $parsed : null;
    }
}
