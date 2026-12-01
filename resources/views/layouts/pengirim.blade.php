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
        <div class="flex min-h-screen w-full flex-col items-center">
            <div class="flex min-h-screen w-full max-w-[390px] flex-col px-[20px] pb-[112px] pt-[16px]">
                @isset($header)
                    <header class="pb-[12px] pt-[4px]">
                        {{ $header }}
                    </header>
                @else
                    <header class="flex h-[64px] items-center justify-between gap-[12px] pb-[12px] pt-[4px]">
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
                                    href="{{ \Illuminate\Support\Facades\Route::has('pengirim.history.index') ? route('pengirim.history.index') : '#' }}"
                                    aria-label="{{ __('portal.aria_search_history') }}"
                                    class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <x-heroicon-o-magnifying-glass class="size-[20px]" />
                                </a>

                                <button
                                    type="button"
                                    aria-label="{{ __('portal.aria_notifications') }}"
                                    class="relative inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <x-heroicon-o-bell class="size-[20px]" />
                                </button>
                            @endisset
                        </div>
                    </header>
                @endisset

                <main class="w-full flex-1">
                    {{ $slot }}
                </main>
            </div>

            <nav
                aria-label="{{ __('portal.aria_bottom_nav') }}"
                class="fixed bottom-0 left-1/2 z-30 h-[73px] w-full max-w-[390px] -translate-x-1/2 border-t border-slate-200/90 bg-white/95 px-[16px] pb-[12px] shadow-[0_-4px_20px_rgba(15,23,42,0.06)] backdrop-blur-[12px]"
            >
                <div class="grid h-[60px] grid-cols-3">
                    @foreach ($navigationItems() as $item)
                        @if ($item['key'] === 'create')
                            <a
                                href="{{ $item['href'] }}"
                                aria-label="{{ $item['aria_label'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                @if (! $item['available']) aria-disabled="true" @endif
                                class="flex h-[60px] flex-col items-center justify-end pb-[10px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 rounded-[8px]"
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
                                        class="size-[20px] {{ $item['active'] ? 'text-[#020617]' : 'text-[#64748b]' }}"
                                    />
                                @else
                                    <x-heroicon-o-document-text
                                        class="size-[20px] {{ $item['active'] ? 'text-[#020617]' : 'text-[#64748b]' }}"
                                    />
                                @endif
                                <span class="text-[11px] leading-[11px] {{ $item['active'] ? 'font-extrabold text-[#020617]' : 'font-semibold text-[#64748b]' }}">
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </nav>
        </div>
    </body>
</html>
