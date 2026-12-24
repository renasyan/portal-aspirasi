<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? __('auth.submitter_home_title') }} — {{ __('portal.school_name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700,800|caveat:700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-screen font-sans text-[#0f172a] antialiased"
        style="background-color: #f8fafc; background-image: radial-gradient(429px 236px at 50% 0%, rgba(254, 215, 170, 0.24) 0%, rgba(254, 226, 192, 0.18) 25%, rgba(255, 247, 237, 0.12) 50%, rgba(255, 247, 237, 0) 100%);"
    >
        @php
            $navItems = $navigationItems();
            $createNavItem = collect($navItems)->firstWhere('key', 'create');
            $desktopPrimaryNavItems = collect($navItems)->reject(fn (array $item): bool => $item['key'] === 'create');
            $authUser = auth()->user();
            $userInitials = $authUser
                ? collect(explode(' ', trim($authUser->name)))
                    ->filter()
                    ->take(2)
                    ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                    ->implode('')
                : '';
            $historyRouteHref = \Illuminate\Support\Facades\Route::has('pengirim.history.index')
                ? route('pengirim.history.index')
                : '#';
            $homeRouteHref = \Illuminate\Support\Facades\Route::has('pengirim.home')
                ? route('pengirim.home')
                : '#';
            $notifications = $recentNotifications($authUser);
            $isParent = $isParentUser($authUser);
            $hideMobileBottomNav = request()->routeIs('pengirim.aspirations.create');
        @endphp

        <div class="flex min-h-screen w-full flex-col items-center {{ $isParent ? 'text-[15px]' : '' }}">
            {{-- Desktop Top Navbar (lg+) --}}
            <nav
                aria-label="{{ __('portal.aria_bottom_nav') }}"
                class="sticky top-0 z-30 hidden w-full border-b border-slate-200/80 bg-white/90 backdrop-blur-md lg:block"
            >
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-6">
                    <div class="flex min-w-0 items-center gap-7">
                        <a
                            href="{{ $homeRouteHref }}"
                            class="flex shrink-0 items-center gap-3 rounded-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <span class="flex size-10 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed]">
                                <img
                                    src="{{ asset('images/auth/header-school-badge.svg') }}"
                                    width="20"
                                    height="20"
                                    alt=""
                                    class="block shrink-0"
                                />
                            </span>
                            <span class="flex flex-col">
                                <span class="text-[15px] font-extrabold leading-[18px] tracking-[-0.35px] text-[#020617]">
                                    Portal Aspirasi
                                </span>
                                <span class="mt-[1px] text-[11.5px] font-medium leading-[15px] text-[#475569]">
                                    {{ __('portal.school_name') }}
                                </span>
                            </span>
                        </a>

                        <div class="flex items-center gap-1.5">
                            @foreach ($desktopPrimaryNavItems as $item)
                                <a
                                    href="{{ $item['href'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    @if (! $item['available']) aria-disabled="true" @endif
                                    class="inline-flex h-11 items-center gap-2 rounded-[10px] px-3.5 text-[13.5px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $item['active'] ? 'border border-[#fed7aa] bg-[#fff7ed] font-bold text-[#9a3412]' : 'font-semibold text-[#475569] hover:bg-slate-100/80 hover:text-[#020617]' }}"
                                >
                                    @if ($item['key'] === 'home')
                                        <x-heroicon-o-home class="size-[17px]" />
                                    @else
                                        <x-heroicon-o-document-text class="size-[17px]" />
                                    @endif
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($createNavItem)
                            <a
                                href="{{ $createNavItem['href'] }}"
                                aria-label="{{ $createNavItem['aria_label'] }}"
                                @if ($createNavItem['active']) aria-current="page" @endif
                                class="inline-flex h-11 items-center gap-1.5 rounded-[12px] bg-[#f97316] px-4 text-[13px] font-bold text-[#0f172a] shadow-[0_6px_14px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2"
                            >
                                <x-heroicon-o-plus class="size-[17px] stroke-[2.4]" />
                                <span>{{ __('portal.form_title') }}</span>
                            </a>
                        @endif

                        <a
                            href="{{ $historyRouteHref }}"
                            aria-label="{{ __('portal.aria_search_history') }}"
                            class="inline-flex size-11 items-center justify-center rounded-[11px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-magnifying-glass class="size-[18px]" />
                        </a>

                        {{-- Desktop Notification Popover --}}
                        <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
                            <button
                                type="button"
                                x-on:click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-haspopup="true"
                                aria-label="{{ __('portal.aria_notifications') }}"
                                class="relative inline-flex size-11 items-center justify-center rounded-[11px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                            >
                                <x-heroicon-o-bell class="size-[18px]" />
                                @if (count($notifications) > 0)
                                    <span class="absolute right-2.5 top-2.5 size-2 rounded-full bg-[#f97316] ring-2 ring-white" aria-hidden="true"></span>
                                @endif
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                x-transition.opacity.duration.120ms
                                role="region"
                                aria-label="{{ __('portal.notifications_title') }}"
                                class="absolute right-0 mt-2 w-80 overflow-hidden rounded-[16px] border border-slate-200/90 bg-white shadow-[0_14px_32px_rgba(15,23,42,0.12)]"
                            >
                                <div class="border-b border-slate-100 px-4 py-3">
                                    <p class="text-[13px] font-extrabold text-[#020617]">{{ __('portal.notifications_title') }}</p>
                                    <p class="mt-0.5 text-[11.5px] font-medium text-[#475569]">{{ __('portal.notifications_email_note') }}</p>
                                </div>
                                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                                    @forelse ($notifications as $notif)
                                        <a
                                            href="{{ $notif['url'] }}"
                                            class="block px-4 py-3 transition hover:bg-[#fff7ed]/60 focus-visible:bg-[#fff7ed] focus-visible:outline-none"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="rounded-[6px] bg-[#fff7ed] px-2 py-0.5 text-[11px] font-bold text-[#9a3412]">{{ $notif['status_label'] }}</span>
                                                <span class="text-[11px] font-medium text-[#64748b]">{{ $notif['date'] }} WIB</span>
                                            </div>
                                            <p class="mt-1.5 line-clamp-2 text-[12.5px] font-semibold text-[#0f172a]">{{ $notif['summary'] }}</p>
                                        </a>
                                    @empty
                                        <p class="px-4 py-5 text-center text-[12.5px] font-medium text-[#475569]">
                                            {{ __('portal.notifications_empty') }}
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        @auth
                            <div
                                class="ml-1 flex items-center gap-2.5 rounded-[12px] border border-slate-200/90 bg-slate-50/90 py-1 pl-1.5 pr-3"
                                title="{{ $submitterIdentity($authUser) }}"
                            >
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-[8px] border border-[#fed7aa] bg-[#fff7ed] text-[11px] font-extrabold text-[#9a3412]">
                                    {{ $userInitials }}
                                </span>
                                <div class="min-w-0 leading-tight">
                                    <p class="max-w-[160px] truncate text-[12.5px] font-bold text-[#0f172a]">
                                        {{ $authUser->name }}
                                    </p>
                                    <p class="whitespace-nowrap text-[11px] font-medium text-[#475569]">
                                        {{ $submitterShortMeta($authUser) }}
                                    </p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    aria-label="{{ __('portal.logout') }}"
                                    title="{{ __('portal.logout') }}"
                                    class="inline-flex h-11 items-center gap-1.5 rounded-[11px] border border-slate-200/90 bg-white px-3 text-[12.5px] font-bold text-[#334155] transition hover:border-rose-200 hover:bg-rose-50 hover:text-[#be123c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-[17px]" />
                                    <span>{{ __('portal.logout') }}</span>
                                </button>
                            </form>
                        @endauth
                    </div>
                </div>
            </nav>

            <div class="flex min-h-screen w-full max-w-[390px] flex-col px-[20px] {{ $hideMobileBottomNav ? 'pb-[96px]' : 'pb-[112px]' }} pt-[16px] lg:min-h-[calc(100vh-4rem)] lg:max-w-6xl lg:px-6 lg:pb-12 lg:pt-8">
                @isset($header)
                    <header class="pb-[12px] pt-[4px] lg:pb-6 lg:pt-0">
                        {{ $header }}
                    </header>
                @else
                    <header class="flex min-h-[64px] items-center justify-between gap-[12px] pb-[12px] pt-[4px] lg:hidden">
                        <div class="min-w-0 flex-1">
                            <h1 class="flex items-center gap-[6px]">
                                <span class="text-[22px] font-extrabold leading-[22px] tracking-[-0.55px] text-[#020617]">
                                    {{ __('portal.submitter_heading_prefix') }}
                                </span>
                                <span class="-rotate-2 font-display text-[28px] font-bold leading-[28px] text-[#c2410c]">
                                    {{ __('portal.submitter_heading_accent') }}
                                </span>
                            </h1>
                            @auth
                                <p class="truncate pt-[4px] text-[12px] font-medium leading-[16px] text-[#475569]">
                                    {{ $submitterIdentity(auth()->user()) }}
                                </p>
                            @endauth
                        </div>

                        <div class="flex shrink-0 items-center gap-[8px]">
                            @isset($headerActions)
                                {{ $headerActions }}
                            @else
                                <a
                                    href="{{ $historyRouteHref }}"
                                    aria-label="{{ __('portal.aria_search_history') }}"
                                    class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <x-heroicon-o-magnifying-glass class="size-[20px]" />
                                </a>

                                {{-- Mobile Notification Popover --}}
                                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
                                    <button
                                        type="button"
                                        x-on:click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-haspopup="true"
                                        aria-label="{{ __('portal.aria_notifications') }}"
                                        class="relative inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                    >
                                        <x-heroicon-o-bell class="size-[20px]" />
                                        @if (count($notifications) > 0)
                                            <span class="absolute right-2.5 top-2.5 size-2 rounded-full bg-[#f97316] ring-2 ring-white" aria-hidden="true"></span>
                                        @endif
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        x-transition.opacity.duration.120ms
                                        role="region"
                                        aria-label="{{ __('portal.notifications_title') }}"
                                        class="absolute right-0 z-40 mt-2 w-[310px] overflow-hidden rounded-[16px] border border-slate-200/90 bg-white shadow-[0_14px_32px_rgba(15,23,42,0.14)]"
                                    >
                                        <div class="border-b border-slate-100 px-4 py-3">
                                            <p class="text-[13px] font-extrabold text-[#020617]">{{ __('portal.notifications_title') }}</p>
                                            <p class="mt-0.5 text-[11.5px] font-medium text-[#475569]">{{ __('portal.notifications_email_note') }}</p>
                                        </div>
                                        <div class="max-h-64 divide-y divide-slate-100 overflow-y-auto">
                                            @forelse ($notifications as $notif)
                                                <a
                                                    href="{{ $notif['url'] }}"
                                                    class="block px-4 py-3 transition hover:bg-[#fff7ed]/60 focus-visible:bg-[#fff7ed] focus-visible:outline-none"
                                                >
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="rounded-[6px] bg-[#fff7ed] px-2 py-0.5 text-[11px] font-bold text-[#9a3412]">{{ $notif['status_label'] }}</span>
                                                        <span class="text-[11px] font-medium text-[#64748b]">{{ $notif['date'] }} WIB</span>
                                                    </div>
                                                    <p class="mt-1.5 line-clamp-2 text-[12.5px] font-semibold text-[#0f172a]">{{ $notif['summary'] }}</p>
                                                </a>
                                            @empty
                                                <p class="px-4 py-5 text-center text-[12.5px] font-medium text-[#475569]">
                                                    {{ __('portal.notifications_empty') }}
                                                </p>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                @auth
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            aria-label="{{ __('portal.logout') }}"
                                            title="{{ __('portal.logout') }}"
                                            class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#334155] transition hover:border-rose-200 hover:bg-rose-50 hover:text-[#be123c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                        >
                                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-[20px]" />
                                        </button>
                                    </form>
                                @endauth
                            @endisset
                        </div>
                    </header>
                @endisset

                <main class="w-full flex-1">
                    {{ $slot }}
                </main>
            </div>

            @if (! $hideMobileBottomNav)
                <nav
                    aria-label="{{ __('portal.aria_bottom_nav') }}"
                    class="fixed bottom-0 left-0 right-0 z-30 h-[73px] w-full border-t border-slate-200/90 bg-white/95 px-[16px] pb-[12px] shadow-[0_-4px_20px_rgba(15,23,42,0.06)] backdrop-blur-[12px] lg:hidden"
                >
                    <div class="mx-auto grid h-[60px] w-full max-w-[390px] grid-cols-3">
                        @foreach ($navItems as $item)
                            @if ($item['key'] === 'create')
                                <a
                                    href="{{ $item['href'] }}"
                                    aria-label="{{ $item['aria_label'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    @if (! $item['available']) aria-disabled="true" @endif
                                    class="flex h-[60px] flex-col items-center justify-end rounded-[8px] pb-[10px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <span class="relative mb-[6px] flex h-[28px] w-[54px] items-center justify-center">
                                        <span class="absolute -top-[28px] flex size-[54px] items-center justify-center rounded-full bg-[#f97316] text-white shadow-[0_0_0_4px_white,0_10px_22px_-6px_rgba(249,115,22,0.45)] transition hover:bg-[#ea580c]">
                                            <x-heroicon-o-plus class="size-[24px] stroke-[2.2]" />
                                        </span>
                                    </span>
                                    <span class="text-[11px] leading-[11px] {{ $item['active'] ? 'font-extrabold text-[#020617]' : 'font-semibold text-[#475569]' }}">
                                        {{ $item['label'] }}
                                    </span>
                                </a>
                            @else
                                <a
                                    href="{{ $item['href'] }}"
                                    aria-label="{{ $item['aria_label'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    @if (! $item['available']) aria-disabled="true" @endif
                                    class="flex h-[60px] flex-col items-center gap-[6px] rounded-[8px] pb-[10px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <span class="h-[3px] w-[40px] rounded-b-full {{ $item['active'] ? 'bg-[#020617]' : 'bg-transparent' }}"></span>
                                    @if ($item['key'] === 'home')
                                        <x-heroicon-o-home
                                            class="size-[20px] {{ $item['active'] ? 'text-[#020617]' : 'text-[#475569]' }}"
                                        />
                                    @else
                                        <x-heroicon-o-document-text
                                            class="size-[20px] {{ $item['active'] ? 'text-[#020617]' : 'text-[#475569]' }}"
                                        />
                                    @endif
                                    <span class="text-[11px] leading-[11px] {{ $item['active'] ? 'font-extrabold text-[#020617]' : 'font-semibold text-[#475569]' }}">
                                        {{ $item['label'] }}
                                    </span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </nav>
            @endif
        </div>
    </body>
</html>
