@php
    $user = auth()->user();
    $identityLine = implode(' · ', array_filter([
        $user->name,
        $user->class_name,
        $user->username,
    ], fn (?string $v): bool => filled($v)));

    $filterTabs = [
        ['key' => 'semua', 'label' => __('portal.filter_all')],
        ['key' => 'selesai', 'label' => __('portal.filter_done')],
        ['key' => 'diproses', 'label' => __('portal.filter_processing')],
        ['key' => 'menunggu', 'label' => __('portal.filter_waiting')],
    ];
@endphp

<x-pengirim-layout :title="__('portal.history_page_title')" active-nav="history">
    <x-slot name="header">
        <div class="space-y-[12px] lg:space-y-5">
            <div class="flex items-center justify-between gap-[12px]">
                <div class="min-w-0 flex-1">
                    <h1 class="flex items-center gap-[6px]">
                        <span class="text-[22px] font-extrabold leading-[22px] tracking-[-0.55px] text-[#020617] lg:text-[28px] lg:leading-[32px]">
                            {{ __('portal.history_heading_prefix') }}
                        </span>
                        <span class="-rotate-2 font-display text-[28px] font-bold leading-[28px] text-[#c2410c] lg:text-[36px] lg:leading-[36px]">
                            {{ __('portal.history_heading_accent') }}
                        </span>
                    </h1>
                    <p class="truncate pt-[4px] text-[12px] font-medium leading-[16px] text-[#475569] lg:hidden">
                        {{ $identityLine }}
                    </p>
                </div>

                <span
                    aria-hidden="true"
                    class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] lg:hidden"
                >
                    <x-heroicon-o-clock class="size-[20px]" />
                </span>
            </div>

            {{-- Search bar & Filter Tabs Toolbar --}}
            <div class="space-y-[12px] lg:flex lg:items-center lg:justify-between lg:gap-4 lg:space-y-0">
                {{-- Search bar --}}
                <form method="GET" action="{{ route('pengirim.history.index') }}" class="relative lg:w-[360px] lg:shrink-0">
                    @if ($activeGroup !== 'semua')
                        <input type="hidden" name="status" value="{{ $activeGroup }}" />
                    @endif
                    <x-heroicon-o-magnifying-glass
                        class="pointer-events-none absolute left-[14px] top-1/2 size-[16px] -translate-y-1/2 text-[#64748b]"
                    />
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('portal.history_search_placeholder') }}"
                        aria-label="{{ __('portal.aria_search_history') }}"
                        class="h-[46px] w-full rounded-[14px] border border-slate-200/90 bg-white pl-[40px] pr-[14px] text-[13.5px] font-medium text-[#0f172a] placeholder:text-[#64748b] shadow-[0_2px_5px_rgba(15,23,42,0.03)] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    />
                </form>

                {{-- 3-Group Status Filter Tabs (D-10) --}}
                <nav aria-label="Saring status riwayat" class="flex items-center gap-[6px] overflow-x-auto pb-[2px] lg:overflow-visible lg:pb-0">
                    @foreach ($filterTabs as $tab)
                        @php
                            $isActive = $activeGroup === $tab['key'];
                            $params = array_filter([
                                'status' => $tab['key'] === 'semua' ? null : $tab['key'],
                                'q' => $search !== '' ? $search : null,
                            ], fn ($v) => $v !== null);
                        @endphp
                        <a
                            href="{{ route('pengirim.history.index', $params) }}"
                            @if ($isActive) aria-current="page" @endif
                            class="inline-flex h-[44px] shrink-0 items-center justify-center rounded-[12px] border px-[14px] text-[12px] leading-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:h-[42px] lg:px-4 {{ $isActive ? 'border-[#f97316] bg-[#fff7ed] font-bold text-[#9a3412]' : 'border-slate-200/90 bg-white font-semibold text-[#334155] hover:bg-slate-50' }}"
                        >
                            {{ $tab['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </x-slot>

    <div class="pt-[4px] lg:pt-0">
        <div class="space-y-[12px] lg:grid lg:grid-cols-2 lg:gap-4 lg:space-y-0">
            @forelse ($aspirations as $aspiration)
                <x-ticket-card
                    :aspiration="$aspiration"
                    :href="route('pengirim.history.show', $aspiration)"
                />
            @empty
                <div class="rounded-[16px] border border-dashed border-slate-200 bg-white/80 px-[16px] py-[32px] text-center lg:col-span-2 lg:py-14">
                    <x-heroicon-o-document-text class="mx-auto size-[28px] text-[#94a3b8]" />
                    <p class="mt-[8px] text-[13px] font-semibold text-[#475569]">
                        {{ $activeGroup === 'semua' && $search === '' ? __('portal.history_empty_title') : __('portal.history_empty_filtered') }}
                    </p>
                    <a
                        href="{{ route('pengirim.aspirations.create', ['focus' => 'memo']) }}"
                        class="mt-[12px] inline-flex h-[40px] items-center gap-[6px] rounded-[12px] bg-[#f97316] px-[14px] text-[12px] font-bold text-[#0f172a] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 focus-visible:ring-offset-2"
                    >
                        <x-heroicon-o-plus class="size-[16px] stroke-[2.4]" />
                        <span>{{ __('portal.history_empty_cta') }}</span>
                    </a>
                </div>
            @endforelse
        </div>

        @if ($aspirations->hasPages())
            <div class="mt-[12px] pt-[8px] lg:mt-6">
                {{ $aspirations->links() }}
            </div>
        @endif
    </div>
</x-pengirim-layout>
