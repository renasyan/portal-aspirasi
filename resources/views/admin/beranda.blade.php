@php
    use App\Enums\Priority;
    use App\Enums\Sentiment;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $queueUrl = Route::has('admin.queue.index') ? route('admin.queue.index') : '#';
    $kpiUrl = Route::has('admin.kpi.index') ? route('admin.kpi.index') : '#';

    $segmentTotal = max(1, $reviewCount + $validationCount + $slaAttentionCount);
    $reviewPercent = (int) round(($reviewCount / $segmentTotal) * 100);
    $validationPercent = (int) round(($validationCount / $segmentTotal) * 100);
    $slaPercent = max(0, 100 - $reviewPercent - $validationPercent);

    $roleLabels = [
        'siswa' => 'Siswa',
        'ortu' => 'Orang tua',
        'guru' => 'Guru',
    ];
@endphp

<x-admin-layout :title="__('auth.admin_home_title')" active-nav="beranda">
    <section class="space-y-[20px]">
        {{-- Header & Primary CTAs --}}
        <div class="flex flex-col gap-[16px] sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="flex flex-wrap items-baseline gap-[8px]">
                    <span class="text-[28px] font-extrabold leading-[35px] tracking-[-0.7px] text-[#020617]">
                        {{ __('portal.admin_heading_prefix') }}
                    </span>
                    <span class="-rotate-1 font-display text-[34px] font-bold leading-[42px] text-[#c2410c]">
                        {{ __('portal.admin_heading_accent') }}
                    </span>
                </h1>
                <p class="mt-[4px] text-[14px] font-medium leading-[20px] text-[#475569]">
                    @if ($isKs)
                        {{ __('admin.home_subtitle_ks', ['validation' => $validationCount]) }}
                    @else
                        {{ __('admin.home_subtitle_pj', ['review' => $reviewCount, 'sla' => $slaAttentionCount]) }}
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-[10px]">
                <a
                    href="{{ $kpiUrl }}"
                    class="inline-flex h-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white px-[16px] text-[14px] font-bold leading-[20px] text-[#1e293b] shadow-[0_2px_4px_rgba(15,23,42,0.04)] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    {{ __('admin.home_cta_kpi') }}
                </a>
                <a
                    href="{{ $queueUrl }}"
                    class="inline-flex h-[44px] items-center justify-center rounded-[12px] bg-[#ea580c] px-[18px] text-[14px] font-bold leading-[20px] text-white shadow-[0_6px_14px_rgba(234,88,12,0.22)] transition hover:bg-[#c2410c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    {{ __('admin.home_cta_queue') }}
                </a>
            </div>
        </div>

        {{-- Summary Card (Figma 348:2 PJ / 349:2 KS) --}}
        <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
            <div class="{{ $isKs ? 'space-y-[18px]' : 'grid gap-[20px] md:grid-cols-[240px_1fr] md:items-center' }}">
                {{-- Role-specific highlight card --}}
                <div class="rounded-[14px] border border-[#fde047] bg-[#fef9c3] p-[16px]">
                    <p class="text-[13px] font-bold leading-[18px] text-[#854d0e]">
                        {{ $isKs ? __('admin.home_card_validation_title') : __('admin.home_card_review_title') }}
                    </p>
                    <p class="mt-[8px] flex items-baseline gap-[8px]">
                        <span class="text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                            {{ $isKs ? $validationCount : $reviewCount }}
                        </span>
                        <span class="text-[14px] font-semibold text-[#334155]">
                            {{ $isKs ? __('admin.home_card_validation_unit') : __('admin.home_card_review_unit') }}
                        </span>
                    </p>
                    @if ($isKs)
                        <p class="mt-[6px] text-[12px] font-semibold leading-[16px] text-[#a16207]">
                            {{ __('admin.home_card_validation_hint') }}
                        </p>
                    @endif
                </div>

                {{-- Active aspirations & proportion bar --}}
                <div class="space-y-[12px]">
                    <div class="flex flex-wrap items-baseline justify-between gap-[8px]">
                        <p class="flex items-baseline gap-[8px]">
                            <span class="text-[28px] font-extrabold leading-[32px] tracking-[-0.6px] text-[#020617]">
                                {{ $activeCount }}
                            </span>
                            <span class="text-[14px] font-medium text-[#475569]">
                                {{ __('admin.home_active_summary') }}
                            </span>
                        </p>
                    </div>

                    <div class="flex h-[8px] w-full gap-[6px] overflow-hidden rounded-full bg-slate-100">
                        @if ($reviewCount > 0)
                            <div
                                class="h-full rounded-full bg-[#f97316]"
                                style="width: {{ max(8, $reviewPercent) }}%"
                            ></div>
                        @endif
                        @if ($validationCount > 0)
                            <div
                                class="h-full rounded-full bg-[#0284c7]"
                                style="width: {{ max(8, $validationPercent) }}%"
                            ></div>
                        @endif
                        @if ($slaAttentionCount > 0)
                            <div
                                class="h-full rounded-full bg-[#e11d48]"
                                style="width: {{ max(8, $slaPercent) }}%"
                            ></div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-x-[18px] gap-y-[6px] text-[13px] font-medium text-[#475569]">
                        <span class="inline-flex items-center gap-[6px]">
                            <span class="h-[10px] w-[4px] rounded-full bg-[#f97316]"></span>
                            <span>{{ __('admin.home_legend_review') }}: <strong class="font-bold text-[#020617]">{{ $reviewCount }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-[6px]">
                            <span class="h-[10px] w-[4px] rounded-full bg-[#0284c7]"></span>
                            <span>{{ __('admin.home_legend_validation') }}: <strong class="font-bold text-[#020617]">{{ $validationCount }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-[6px]">
                            <span class="h-[10px] w-[4px] rounded-full bg-[#e11d48]"></span>
                            <span>{{ __('admin.home_legend_sla') }}: <strong class="font-bold text-[#be123c]">{{ $slaAttentionCount }}</strong></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Prioritas hari ini --}}
        <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
            <div>
                <h2 class="text-[16px] font-extrabold leading-[22px] text-[#020617]">
                    {{ __('admin.home_priority_title') }}
                </h2>
                <p class="mt-[2px] text-[13px] font-medium text-[#64748b]">
                    {{ __('admin.home_priority_subtitle') }}
                </p>
            </div>

            {{-- Filter pills --}}
            <div class="mt-[14px] flex flex-wrap items-center gap-[8px]">
                @foreach ([
                    'all' => __('admin.home_filter_all'),
                    'review' => __('admin.home_filter_review'),
                    'validation' => __('admin.home_filter_validation'),
                    'sla' => __('admin.home_filter_sla'),
                ] as $key => $label)
                    <a
                        href="{{ route('admin.beranda', $key === 'all' ? [] : ['filter' => $key]) }}"
                        class="inline-flex h-[36px] items-center rounded-[10px] border px-[14px] text-[13px] font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $activeFilter === $key ? 'border-[#fb923c] bg-[#fff7ed] text-[#c2410c]' : 'border-slate-200 bg-white text-[#475569] hover:bg-slate-50' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Ticket list --}}
            @if ($priorityItems->isEmpty())
                <div class="mt-[16px] rounded-[14px] border border-dashed border-slate-200 bg-slate-50/70 px-[16px] py-[28px] text-center">
                    <p class="text-[14px] font-medium text-[#64748b]">
                        {{ __('admin.home_empty') }}
                    </p>
                </div>
            @else
                <div class="mt-[16px] divide-y divide-slate-200/80">
                    @foreach ($priorityItems as $item)
                        @php
                            /** @var \App\Models\Aspiration $aspiration */
                            $aspiration = $item['aspiration'];
                            /** @var \App\Support\SlaStatus $sla */
                            $sla = $item['sla'];
                            $detailUrl = Route::has('admin.aspirations.show')
                                ? route('admin.aspirations.show', $aspiration)
                                : $queueUrl;
                            $sentiment = $aspiration->effectiveSentiment();
                            $priority = $aspiration->priority;
                            $submitterRole = $roleLabels[$aspiration->user?->primaryRole()?->value ?? ''] ?? '';
                        @endphp

                        <article class="py-[16px] first:pt-[4px] last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-[8px]">
                                <span class="text-[12px] font-extrabold tracking-[0.2px] text-[#0f172a]">
                                    #{{ $aspiration->ticket_code }}
                                </span>
                                <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                            </div>

                            <h3 class="mt-[6px] text-[15px] font-bold leading-[22px] text-[#020617]">
                                {{ Str::limit($aspiration->memo, 110) }}
                            </h3>

                            <p class="mt-[2px] text-[13px] font-medium text-[#64748b]">
                                {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif
                                · {{ $aspiration->category?->name }}
                            </p>

                            <div class="mt-[10px] flex flex-wrap items-center gap-[8px]">
                                <x-status-badge :status="$aspiration->status" />

                                @if ($sentiment !== null)
                                    <span @class([
                                        'inline-flex items-center rounded-[8px] border px-[10px] py-[2px] text-[11px] font-bold leading-[16.5px]',
                                        'border-[#fecdd3] bg-[#fff1f2] text-[#be123c]' => $sentiment === Sentiment::Negatif,
                                        'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]' => $sentiment === Sentiment::Positif,
                                        'border-slate-200 bg-slate-100 text-[#475569]' => $sentiment === Sentiment::Netral,
                                    ])>
                                        {{ __('admin.sentiment_'.$sentiment->value) }}
                                    </span>
                                @endif

                                @if ($priority !== null)
                                    <span @class([
                                        'inline-flex items-center rounded-[8px] border px-[10px] py-[2px] text-[11px] font-bold leading-[16.5px]',
                                        'border-[#fecdd3] bg-[#fff1f2] text-[#be123c]' => $priority === Priority::Tinggi,
                                        'border-[#bae6fd] bg-[#f0f9ff] text-[#0369a1]' => $priority === Priority::Sedang,
                                        'border-slate-200 bg-slate-50 text-[#475569]' => $priority === Priority::Rendah,
                                    ])>
                                        {{ __('admin.priority_'.$priority->value) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-[8px] border border-[#fde047] bg-[#fef9c3] px-[10px] py-[2px] text-[11px] font-bold leading-[16.5px] text-[#854d0e]">
                                        {{ __('admin.priority_unset') }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-[12px]">
                                <a
                                    href="{{ $detailUrl }}"
                                    class="inline-flex h-[40px] w-full items-center justify-center rounded-[10px] border border-slate-200/90 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    {{ __('admin.home_open_detail') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Footer --}}
            <div class="mt-[18px] flex flex-wrap items-center justify-between gap-[12px] border-t border-slate-200/80 pt-[14px]">
                <p class="text-[13px] font-medium text-[#64748b]">
                    {{ __('admin.home_showing_count', ['shown' => $priorityItems->count(), 'total' => $activeCount]) }}
                </p>

                <a
                    href="{{ $queueUrl }}"
                    class="inline-flex h-[38px] items-center gap-[6px] rounded-[10px] border border-slate-200/90 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <span>{{ __('admin.home_see_full_queue', ['count' => $activeCount]) }}</span>
                    <x-heroicon-o-chevron-right class="size-[15px]" />
                </a>
            </div>
        </div>
    </section>
</x-admin-layout>
