@php
    $formHref = \Illuminate\Support\Facades\Route::has('pengirim.aspirations.create')
        ? route('pengirim.aspirations.create', ['focus' => 'memo'])
        : '#';

    $historyHref = \Illuminate\Support\Facades\Route::has('pengirim.history.index')
        ? route('pengirim.history.index')
        : '#';

    $hasDetailRoute = \Illuminate\Support\Facades\Route::has('pengirim.history.show');

    $filterTabs = [
        ['key' => 'semua', 'label' => __('portal.filter_all')],
        ['key' => 'selesai', 'label' => __('portal.filter_done')],
        ['key' => 'diproses', 'label' => __('portal.filter_processing')],
        ['key' => 'menunggu', 'label' => __('portal.filter_waiting')],
    ];
@endphp

<x-pengirim-layout :title="__('auth.submitter_home_title')" active-nav="home">
    @if (session('status'))
        <div
            role="status"
            class="mb-[14px] flex items-start gap-[10px] rounded-[14px] border border-[#a7f3d0] bg-[#ecfdf5] px-[14px] py-[12px] text-[12.5px] font-semibold text-[#065f46]"
        >
            <x-heroicon-o-check-circle class="mt-[1px] size-[18px] shrink-0 text-[#059669]" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Section: Sunny Yellow Memo Kendala Kelas + 3D Push Pin (Figma 342:2) --}}
    <section aria-label="{{ __('portal.memo_card_title') }}" class="pb-[20px] pt-[16px]">
        <div class="relative">
            {{-- Stacked pastel cards behind memo --}}
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 rotate-2 rounded-[16px] border border-[#99f6e4]/60 bg-[#ccfbf1]"
            ></div>
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 -rotate-1 rounded-[16px] border border-[#fed7aa]/60 bg-[#ffedd5]"
            ></div>

            {{-- 3D Push Pin --}}
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -top-[14px] left-1/2 z-20 flex -translate-x-1/2 flex-col items-center drop-shadow-[0_3px_5px_rgba(15,23,42,0.26)]"
            >
                <span class="flex size-[20px] items-center justify-center rounded-full border-2 border-[#334155] bg-[#0f172a] shadow">
                    <span class="size-[6px] rounded-full bg-[#94a3b8]"></span>
                </span>
                <span class="-mt-[2px] h-[10px] w-[2px] bg-[#334155]"></span>
            </div>

            {{-- Front Sunny Yellow Memo Card --}}
            <a
                href="{{ $formHref }}"
                class="relative z-10 block rounded-[16px] border border-[#fde047] bg-[#fef9c3] px-[20px] pb-[16px] pt-[28px] shadow-[0_10px_24px_rgba(180,83,9,0.14),0_3px_8px_rgba(15,23,42,0.04)] transition hover:-translate-y-[1px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <span class="text-[12px] font-bold leading-[16px] text-[#451a03]/80">
                        {{ __('portal.memo_card_title') }}
                    </span>
                    <span class="rounded-[8px] bg-[#fde68a]/90 px-[10px] py-[2px] text-[11px] font-semibold leading-[16.5px] text-[#451a03]">
                        {{ __('portal.memo_sla_badge') }}
                    </span>
                </div>

                <p class="mt-[10px] font-display text-[24px] font-bold leading-[31px] text-[#020617]">
                    {{ __('portal.memo_template_prefix') }}
                    <span class="inline-block bg-gradient-to-b from-transparent from-[65%] to-[#f97316]/25 to-[65%] px-[2px] text-[#c2410c]">
                        ........................
                    </span>
                    {{ __('portal.memo_template_middle') }}
                    <span class="inline-block bg-gradient-to-b from-transparent from-[65%] to-[#f97316]/25 to-[65%] px-[2px] text-[#c2410c]">
                        ........................
                    </span>
                    {{ __('portal.memo_template_suffix') }}
                </p>

                <p class="mt-[8px] text-[12.5px] font-medium leading-[20px] text-[#451a03]/80">
                    {{ __('portal.memo_card_description') }}
                </p>

                <div class="mt-[12px] flex items-center justify-between border-t border-[#fcd34d]/60 pt-[12px]">
                    <span class="text-[12px] font-medium leading-[16px] text-[#451a03]/75">
                        {{ __('portal.memo_card_hint') }}
                    </span>
                    <span class="inline-flex items-center gap-[4px] text-[12px] font-bold leading-[16px] text-[#c2410c]">
                        <span>{{ __('portal.memo_card_cta') }}</span>
                        <x-heroicon-o-arrow-right class="size-[14px]" />
                    </span>
                </div>
            </a>
        </div>
    </section>

    {{-- Section: Riwayat Kendala + Filter 3 Grup (D-10) --}}
    <section aria-label="{{ __('portal.history_section_title') }}" class="pt-[4px]">
        <div class="flex items-center justify-between gap-[8px]">
            <h2 class="text-[14px] font-extrabold leading-[20px] tracking-[-0.35px] text-[#020617]">
                {{ __('portal.history_section_title') }}
            </h2>
            <a
                href="{{ $historyHref }}"
                class="inline-flex min-h-[44px] items-center rounded-[8px] px-[4px] text-[12px] font-bold leading-[16px] text-[#c2410c] transition hover:text-[#9a3412] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                {{ __('portal.history_see_all', ['count' => $totalCount]) }}
            </a>
        </div>

        <nav
            aria-label="Saring status riwayat"
            class="flex items-center gap-[6px] overflow-x-auto pb-[2px] pt-[8px]"
        >
            @foreach ($filterTabs as $tab)
                @php
                    $isActive = $activeGroup === $tab['key'];
                    $tabUrl = $tab['key'] === 'semua'
                        ? route('pengirim.home')
                        : route('pengirim.home', ['status' => $tab['key']]);
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    @if ($isActive) aria-current="page" @endif
                    class="inline-flex h-[44px] shrink-0 items-center justify-center rounded-[12px] border px-[14px] text-[12px] leading-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $isActive ? 'border-[#f97316] bg-[#fff7ed] font-bold text-[#9a3412]' : 'border-slate-200/90 bg-white font-semibold text-[#334155] hover:bg-slate-50' }}"
                >
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-[12px] space-y-[12px]">
            @forelse ($aspirations as $aspiration)
                <x-ticket-card
                    :aspiration="$aspiration"
                    :href="$hasDetailRoute ? route('pengirim.history.show', $aspiration) : null"
                />
            @empty
                <div class="rounded-[16px] border border-dashed border-slate-200 bg-white/80 px-[16px] py-[28px] text-center">
                    <x-heroicon-o-chat-bubble-bottom-center-text class="mx-auto size-[26px] text-[#94a3b8]" />
                    <p class="mt-[8px] text-[13px] font-semibold text-[#475569]">
                        {{ $activeGroup === 'semua' ? __('portal.history_empty_title') : __('portal.history_empty_filtered') }}
                    </p>
                    @if ($activeGroup === 'semua')
                        <a
                            href="{{ $formHref }}"
                            class="mt-[12px] inline-flex h-[40px] items-center gap-[6px] rounded-[12px] bg-[#f97316] px-[14px] text-[12px] font-bold text-white transition hover:bg-[#ea580c]"
                        >
                            <x-heroicon-o-plus class="size-[16px]" />
                            <span>{{ __('portal.history_empty_cta') }}</span>
                        </a>
                    @endif
                </div>
            @endforelse
        </div>
    </section>
</x-pengirim-layout>
