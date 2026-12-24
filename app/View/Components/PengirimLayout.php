<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class PengirimLayout extends Component
{
    public string $resolvedActiveNav;

    /** @var list<array{ticket_code: string, status_label: string, summary: string, date: string, url: string}>|null */
    private ?array $cachedNotifications = null;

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

    public function submitterShortMeta(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        $parts = array_filter([
            $user->class_name ?? $user->primaryRole()?->label(),
            $user->username,
        ], fn (?string $value): bool => filled($value));

        return implode(' · ', $parts);
    }

    public function isParentUser(?User $user): bool
    {
        return $user?->primaryRole()?->value === 'ortu';
    }

    /**
     * Recent status updates from school staff for the notification bell popover.
     *
     * @return list<array{ticket_code: string, status_label: string, summary: string, date: string, url: string}>
     */
    public function recentNotifications(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        if ($this->cachedNotifications !== null) {
            return $this->cachedNotifications;
        }

        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

        $this->cachedNotifications = Aspiration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
                AspirationStatus::Resolved->value,
                AspirationStatus::Rejected->value,
            ])
            ->latest('updated_at')
            ->limit(4)
            ->get(['id', 'ticket_code', 'memo', 'status', 'updated_at'])
            ->map(function (Aspiration $item) use ($timezone): array {
                $updatedAt = CarbonImmutable::parse($item->updated_at)
                    ->setTimezone($timezone)
                    ->locale('id')
                    ->translatedFormat('d M, H.i');

                return [
                    'ticket_code' => $item->ticket_code,
                    'status_label' => $item->status->submitterLabel(),
                    'summary' => Str::limit(trim($item->memo), 60),
                    'date' => $updatedAt,
                    'url' => Route::has('pengirim.history.show')
                        ? route('pengirim.history.show', $item)
                        : '#',
                ];
            })
            ->values()
            ->all();

        return $this->cachedNotifications;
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
