<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Enums\AspirationStatus;
use App\Enums\Role;
use App\Models\Aspiration;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Illuminate\View\View;

class AdminLayout extends Component
{
    public string $resolvedActiveNav;

    public int $resolvedQueueCount;

    public ?Role $currentRole;

    public function __construct(
        public ?string $title = null,
        public ?string $activeNav = null,
        public ?int $queueCount = null,
    ) {
        $this->resolvedActiveNav = $activeNav ?? $this->detectActiveNav();
        $this->currentRole = auth()->user()?->primaryRole();
        $this->resolvedQueueCount = $queueCount ?? Aspiration::query()
            ->whereIn('status', [
                AspirationStatus::Pending->value,
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
            ])
            ->count();
    }

    /**
     * @return list<array{key: string, label: string, icon: string, href: string, active: bool, available: bool, badge: ?int}>
     */
    public function primaryNavItems(): array
    {
        return [
            [
                'key' => 'beranda',
                'label' => __('portal.nav_admin_home'),
                'icon' => 'home',
                'href' => $this->routeOrFallback('admin.beranda'),
                'active' => $this->resolvedActiveNav === 'beranda',
                'available' => Route::has('admin.beranda'),
                'badge' => null,
            ],
            [
                'key' => 'antrean',
                'label' => __('portal.nav_admin_queue'),
                'icon' => 'queue-list',
                'href' => $this->routeOrFallback('admin.queue.index'),
                'active' => $this->resolvedActiveNav === 'antrean',
                'available' => Route::has('admin.queue.index'),
                'badge' => $this->resolvedQueueCount > 0 ? $this->resolvedQueueCount : null,
            ],
            [
                'key' => 'kpi',
                'label' => __('portal.nav_admin_kpi'),
                'icon' => 'chart-bar',
                'href' => $this->routeOrFallback('admin.kpi.index'),
                'active' => $this->resolvedActiveNav === 'kpi',
                'available' => Route::has('admin.kpi.index'),
                'badge' => null,
            ],
        ];
    }

    /**
     * Role-scoped secondary sidebar group: PJ sees Manajemen akun; KS sees Pengaturan.
     *
     * @return ?array{heading: string, items: list<array{key: string, label: string, icon: string, href: string, active: bool, available: bool}>}
     */
    public function secondaryNavGroup(): ?array
    {
        if ($this->currentRole === Role::Pj) {
            return [
                'heading' => __('portal.menu_management'),
                'items' => [
                    [
                        'key' => 'akun',
                        'label' => __('portal.nav_admin_accounts'),
                        'icon' => 'users',
                        'href' => $this->routeOrFallback('admin.accounts.index'),
                        'active' => $this->resolvedActiveNav === 'akun',
                        'available' => Route::has('admin.accounts.index'),
                    ],
                ],
            ];
        }

        if ($this->currentRole === Role::Ks) {
            return [
                'heading' => __('portal.menu_policy'),
                'items' => [
                    [
                        'key' => 'pengaturan',
                        'label' => __('portal.nav_admin_settings'),
                        'icon' => 'cog-6-tooth',
                        'href' => $this->routeOrFallback('admin.settings.index'),
                        'active' => $this->resolvedActiveNav === 'pengaturan',
                        'available' => Route::has('admin.settings.index'),
                    ],
                ],
            ];
        }

        return null;
    }

    public function roleInitials(): string
    {
        return match ($this->currentRole) {
            Role::Pj => 'PJ',
            Role::Ks => 'KS',
            default => 'AD',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->currentRole) {
            Role::Pj => __('portal.role_pj'),
            Role::Ks => __('portal.role_ks'),
            default => '',
        };
    }

    public function render(): View
    {
        return view('layouts.admin');
    }

    private function detectActiveNav(): string
    {
        return match (true) {
            request()->routeIs('admin.queue.*', 'admin.aspirations.*') => 'antrean',
            request()->routeIs('admin.kpi.*') => 'kpi',
            request()->routeIs('admin.accounts.*') => 'akun',
            request()->routeIs('admin.settings.*') => 'pengaturan',
            default => 'beranda',
        };
    }

    private function routeOrFallback(string $routeName): string
    {
        return Route::has($routeName) ? route($routeName) : '#';
    }
}
