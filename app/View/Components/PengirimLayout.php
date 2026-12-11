<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Illuminate\View\View;

class PengirimLayout extends Component
{
    public string $resolvedActiveNav;

    public function __construct(
        public ?string $title = null,
        public ?string $activeNav = null,
    ) {
        $this->resolvedActiveNav = $activeNav ?? $this->detectActiveNav();
    }

    /**
     * @return list<array{key: string, label: string, aria_label: string, href: string, active: bool, available: bool}>
     */
    public function navigationItems(): array
    {
        return [
            [
                'key' => 'home',
                'label' => __('portal.nav_home'),
                'aria_label' => __('portal.nav_home'),
                'href' => $this->routeOrFallback('pengirim.home'),
                'active' => $this->resolvedActiveNav === 'home',
                'available' => Route::has('pengirim.home'),
            ],
            [
                'key' => 'create',
                'label' => __('portal.nav_add'),
                'aria_label' => __('portal.aria_add_aspiration'),
                'href' => $this->routeOrFallback('pengirim.aspirations.create'),
                'active' => $this->resolvedActiveNav === 'create',
                'available' => Route::has('pengirim.aspirations.create'),
            ],
            [
                'key' => 'history',
                'label' => __('portal.nav_history'),
                'aria_label' => __('portal.nav_history'),
                'href' => $this->routeOrFallback('pengirim.history.index'),
                'active' => $this->resolvedActiveNav === 'history',
                'available' => Route::has('pengirim.history.index'),
            ],
        ];
    }

    public function submitterIdentity(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        $parts = array_filter([
            $user->name,
            $user->class_name,
            $user->username,
        ], fn (?string $value): bool => filled($value));

        return implode(' · ', $parts);
    }

    public function render(): View
    {
        return view('layouts.pengirim');
    }

    private function detectActiveNav(): string
    {
        if (request()->routeIs('pengirim.aspirations.*')) {
            return 'create';
        }

        if (request()->routeIs('pengirim.history.*')) {
            return 'history';
        }

        return 'home';
    }

    private function routeOrFallback(string $routeName): string
    {
        return Route::has($routeName) ? route($routeName) : '#';
    }
}
