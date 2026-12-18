<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? __('auth.admin_home_title') }} — {{ __('portal.school_name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700,800|caveat:700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-screen font-sans text-[#0f172a] antialiased"
        style="background-color: #f8fafc; background-image: radial-gradient(960px 260px at 55% 0%, rgba(254, 215, 170, 0.22) 0%, rgba(254, 226, 194, 0.17) 25%, rgba(255, 247, 237, 0.12) 50%, rgba(255, 247, 237, 0) 100%);"
    >
        <div x-data="{ sidebarOpen: false }" class="flex min-h-screen w-full">
            {{-- Mobile drawer backdrop --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-slate-900/30 backdrop-blur-[2px] lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Desktop & mobile drawer sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-40 flex w-[264px] shrink-0 flex-col justify-between border-r border-slate-200/80 bg-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen"
            >
                <div class="flex flex-1 flex-col overflow-y-auto">
                    {{-- Brand Header --}}
                    <div class="flex h-[72px] shrink-0 items-center justify-between border-b border-slate-200/70 px-[20px]">
                        <a
                            href="{{ route('admin.beranda') }}"
                            class="flex min-w-0 items-center gap-[12px] rounded-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[#ea580c]">
                                <x-heroicon-o-academic-cap class="size-[20px]" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-[14px] font-extrabold leading-[20px] tracking-[-0.35px] text-[#020617]">
                                    {{ __('portal.school_name') }}
                                </span>
                                <span class="block truncate text-[12px] font-medium leading-[16px] text-[#64748b]">
                                    {{ __('portal.school_tagline') }}
                                </span>
                            </span>
                        </a>

                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            aria-label="{{ __('portal.aria_close_menu') }}"
                            class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#334155] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:hidden"
                        >
                            <x-heroicon-o-x-mark class="size-[20px]" />
                        </button>
                    </div>

                    {{-- Navigation --}}
                    <nav aria-label="{{ __('portal.aria_admin_nav') }}" class="flex flex-col p-[16px]">
                        <div>
                            <p class="px-[12px] text-[12px] font-semibold leading-[16px] text-[#64748b]">
                                {{ __('portal.menu_primary') }}
                            </p>
                            <div class="mt-[8px] space-y-[4px]">
                                @foreach ($primaryNavItems() as $item)
                                    <a
                                        href="{{ $item['href'] }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        @if (! $item['available']) aria-disabled="true" @endif
                                        class="flex h-[44px] items-center justify-between rounded-[12px] border px-[12px] text-[14px] leading-[20px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $item['active'] ? 'border-[#fed7aa] bg-[#fff7ed] font-bold text-[#9a3412]' : 'border-transparent font-semibold text-[#334155] hover:bg-slate-50' }}"
                                    >
                                        <span class="flex items-center gap-[12px]">
                                            @if ($item['icon'] === 'home')
                                                <x-heroicon-o-home
                                                    class="size-[20px] {{ $item['active'] ? 'text-[#ea580c]' : 'text-[#64748b]' }}"
                                                />
                                            @elseif ($item['icon'] === 'queue-list')
                                                <x-heroicon-o-queue-list
                                                    class="size-[20px] {{ $item['active'] ? 'text-[#ea580c]' : 'text-[#64748b]' }}"
                                                />
                                            @else
                                                <x-heroicon-o-chart-bar
                                                    class="size-[20px] {{ $item['active'] ? 'text-[#ea580c]' : 'text-[#64748b]' }}"
                                                />
                                            @endif
                                            <span>{{ $item['label'] }}</span>
                                        </span>

                                        @if ($item['badge'] !== null)
                                            <span class="rounded-[8px] bg-[#f1f5f9] px-[8px] py-[2px] text-[12px] font-bold leading-[16px] text-[#334155]">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        @if ($secondaryGroup = $secondaryNavGroup())
                            <div class="mt-[24px]">
                                <p class="px-[12px] text-[12px] font-semibold leading-[16px] text-[#64748b]">
                                    {{ $secondaryGroup['heading'] }}
                                </p>
                                <div class="mt-[8px] space-y-[4px]">
                                    @foreach ($secondaryGroup['items'] as $item)
                                        <a
                                            href="{{ $item['href'] }}"
                                            @if ($item['active']) aria-current="page" @endif
                                            @if (! $item['available']) aria-disabled="true" @endif
                                            class="flex h-[44px] items-center gap-[12px] rounded-[12px] border px-[12px] text-[14px] leading-[20px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $item['active'] ? 'border-[#fed7aa] bg-[#fff7ed] font-bold text-[#9a3412]' : 'border-transparent font-semibold text-[#334155] hover:bg-slate-50' }}"
                                        >
                                            @if ($item['icon'] === 'users')
                                                <x-heroicon-o-users
                                                    class="size-[20px] {{ $item['active'] ? 'text-[#ea580c]' : 'text-[#64748b]' }}"
                                                />
                                            @else
                                                <x-heroicon-o-cog-6-tooth
                                                    class="size-[20px] {{ $item['active'] ? 'text-[#ea580c]' : 'text-[#64748b]' }}"
                                                />
                                            @endif
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </nav>
                </div>

                {{-- Sidebar Footer: Admin identity + Logout --}}
                <div class="shrink-0 border-t border-slate-200/70 bg-[#f8fafc]/60 p-[16px]">
                    @auth
                        <div class="flex items-center gap-[12px] px-[4px]">
                            <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[12px] font-extrabold leading-[16px] text-[#9a3412]">
                                {{ $roleInitials() }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[14px] font-bold leading-[17.5px] text-[#020617]">
                                    {{ auth()->user()->name }}
                                </p>
                                <p class="truncate pt-[2px] text-[12px] font-medium leading-[15px] text-[#64748b]">
                                    {{ $roleLabel() }}
                                </p>
                            </div>
                        </div>
                    @endauth

                    <form method="POST" action="{{ route('logout') }}" class="mt-[12px]">
                        @csrf
                        <button
                            type="submit"
                            class="flex h-[44px] w-full items-center justify-center gap-[8px] rounded-[12px] border border-slate-200/90 bg-white px-[16px] text-[14px] font-bold leading-[20px] text-[#1e293b] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-[16px] text-[#475569]" />
                            <span>{{ __('portal.logout') }}</span>
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Main content column --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex h-[72px] shrink-0 items-center border-b border-slate-200/80 bg-white/90 backdrop-blur-[6px]">
                    <div class="mx-auto flex w-full max-w-[1440px] items-center justify-between gap-[16px] px-[20px] sm:px-[24px] lg:px-[32px]">
                        <div class="flex min-w-0 flex-1 items-center gap-[10px]">
                            <button
                                type="button"
                                @click="sidebarOpen = !sidebarOpen"
                                aria-label="{{ __('portal.aria_open_menu') }}"
                                class="inline-flex h-[44px] shrink-0 items-center gap-[8px] rounded-[12px] border border-slate-200 bg-white px-[14px] text-[14px] font-bold leading-[20px] text-[#1e293b] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:hidden"
                            >
                                <x-heroicon-o-bars-3 class="size-[20px]" />
                                <span>{{ __('portal.topbar_menu') }}</span>
                            </button>

                            @isset($topbarSearch)
                                {{ $topbarSearch }}
                            @else
                                <form
                                    method="GET"
                                    action="{{ \Illuminate\Support\Facades\Route::has('admin.queue.index') ? route('admin.queue.index') : '#' }}"
                                    class="relative w-full max-w-[420px]"
                                >
                                    <x-heroicon-o-magnifying-glass
                                        class="pointer-events-none absolute left-[14px] top-1/2 size-[16px] -translate-y-1/2 text-[#64748b]"
                                    />
                                    <input
                                        type="search"
                                        name="q"
                                        value="{{ request('q') }}"
                                        placeholder="{{ __('portal.topbar_search_placeholder') }}"
                                        aria-label="{{ __('portal.topbar_search_placeholder') }}"
                                        class="h-[44px] w-full rounded-[12px] border border-slate-200 bg-slate-50/70 pl-[40px] pr-[16px] text-[14px] font-medium text-[#0f172a] placeholder:text-[#64748b] transition focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                                    />
                                </form>
                            @endisset
                        </div>

                        <div class="flex shrink-0 items-center gap-[8px]">
                            @isset($topbarActions)
                                {{ $topbarActions }}
                            @else
                                <button
                                    type="button"
                                    aria-label="{{ __('portal.aria_admin_notifications') }}"
                                    class="relative inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200 bg-white text-[#1e293b] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <x-heroicon-o-bell class="size-[20px]" />
                                </button>
                            @endisset
                        </div>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-[1440px] flex-1 px-[20px] py-[24px] sm:px-[24px] lg:px-[32px] lg:py-[28px]">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
