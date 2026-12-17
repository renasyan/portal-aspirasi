@php
    use App\Enums\AspirationStatus;
    use App\Enums\Priority;
    use App\Enums\Sentiment;
    use App\Support\SlaStatus;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $hasFilters = $filters['type'] !== 'all'
        || $filters['status'] !== 'all'
        || $filters['category'] !== null
        || $filters['priority'] !== ''
        || $filters['sla']
        || $filters['q'] !== '';

    $roleLabels = [
        'siswa' => 'Siswa',
        'ortu' => 'Orang tua',
        'guru' => 'Guru',
    ];

    $typeTabs = [
        'all' => ['label' => 'Semua', 'count' => $typeCounts['all'] ?? $totalCount],
        'keluhan' => ['label' => 'Keluhan & Saran', 'count' => $typeCounts['keluhan'] ?? 0],
        'apresiasi' => ['label' => 'Apresiasi', 'count' => $typeCounts['apresiasi'] ?? 0],
    ];

    $statusOptions = [
        AspirationStatus::Pending->value => ['label' => __('admin.queue_tab_pending'), 'count' => $statusCounts[AspirationStatus::Pending->value] ?? 0],
        AspirationStatus::Approved->value => ['label' => __('admin.queue_tab_approved'), 'count' => $statusCounts[AspirationStatus::Approved->value] ?? 0],
        AspirationStatus::InProgress->value => ['label' => __('admin.queue_tab_in_progress'), 'count' => $statusCounts[AspirationStatus::InProgress->value] ?? 0],
        AspirationStatus::Resolved->value => ['label' => __('admin.queue_tab_resolved'), 'count' => $statusCounts[AspirationStatus::Resolved->value] ?? 0],
        AspirationStatus::Rejected->value => ['label' => __('admin.queue_tab_rejected'), 'count' => $statusCounts[AspirationStatus::Rejected->value] ?? 0],
    ];
@endphp

<x-admin-layout :title="__('admin.queue_title')" active-nav="antrean">
    {{-- Hindari search bar dobel dengan toolbar filter tabel di bawah --}}
    <x-slot name="topbarSearch"></x-slot>

    <section class="space-y-[20px]">
        {{-- Header --}}
        <div class="flex flex-col gap-[14px] sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="flex flex-wrap items-baseline gap-[8px]">
                    <span class="text-[28px] font-extrabold leading-[32px] tracking-[-0.7px] text-[#020617]">
                        {{ __('admin.queue_heading_prefix') }}
                    </span>
                    <span class="-rotate-1 font-display text-[34px] font-bold leading-[34px] text-[#c2410c]">
                        {{ __('admin.queue_heading_accent') }}
                    </span>
                </h1>
                <p class="mt-[4px] text-[14px] font-medium leading-[20px] text-[#475569]">
                    {{ __('admin.queue_subtitle', ['total' => $totalCount, 'sla' => $slaAttentionCount]) }}
                </p>
            </div>

            <a
                href="{{ route('admin.queue.index', array_filter([
                    'type' => $filters['type'] !== 'all' ? $filters['type'] : null,
                    'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    'category' => $filters['category'],
                    'priority' => $filters['priority'] !== '' ? $filters['priority'] : null,
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'sla' => $filters['sla'] ? null : 'attention',
                ])) }}"
                class="inline-flex h-[42px] shrink-0 items-center justify-center gap-[8px] rounded-[12px] border px-[16px] text-[13px] font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $filters['sla'] ? 'border-[#fda4af] bg-[#fff1f2] text-[#9f1239]' : ($slaAttentionCount > 0 ? 'border-[#fecdd3] bg-white text-[#9f1239] hover:border-[#fda4af] hover:bg-[#fff1f2]/60' : 'border-slate-200 bg-white text-[#1e293b] hover:border-slate-300 hover:bg-slate-50') }}"
            >
                @if ($slaAttentionCount > 0)
                    <span class="size-[7px] rounded-full bg-[#e11d48]" aria-hidden="true"></span>
                @endif
                <span>{{ __('admin.queue_focus_sla', ['count' => $slaAttentionCount]) }}</span>
            </a>
        </div>

        {{-- Main Card --}}
        <div class="rounded-[16px] border border-slate-200/90 bg-white shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
            {{-- Type Tabs: Semua · Keluhan & Saran · Apresiasi --}}
            <div class="flex items-center gap-[6px] overflow-x-auto border-b border-slate-200/80 px-[16px] pt-[12px]">
                @foreach ($typeTabs as $typeKey => $tab)
                    @php $active = $filters['type'] === $typeKey; @endphp
                    <a
                        href="{{ route('admin.queue.index', array_filter([
                            'type' => $typeKey === 'all' ? null : $typeKey,
                            'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                            'category' => $filters['category'],
                            'priority' => $filters['priority'] !== '' ? $filters['priority'] : null,
                            'sla' => $filters['sla'] ? 'attention' : null,
                            'q' => $filters['q'] !== '' ? $filters['q'] : null,
                        ])) }}"
                        @if ($active) aria-current="page" @endif
                        class="inline-flex shrink-0 items-center gap-[8px] border-b-2 px-[14px] pb-[12px] pt-[4px] text-[13.5px] font-bold transition {{ $active ? 'border-[#f97316] text-[#020617]' : 'border-transparent text-[#64748b] hover:text-[#0f172a]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-[6px] px-[7px] py-[1px] font-mono text-[11px] font-bold {{ $active ? 'bg-[#fff7ed] text-[#c2410c]' : 'bg-slate-100 text-[#475569]' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Search & Filter Form (Status, Kategori, Prioritas) --}}
            <form method="GET" action="{{ route('admin.queue.index') }}" class="space-y-[12px] border-b border-slate-200/80 p-[16px]">
                @if ($filters['type'] !== 'all')
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
                @if ($filters['sla'])
                    <input type="hidden" name="sla" value="attention">
                @endif

                <div class="grid gap-[10px] md:grid-cols-2 xl:grid-cols-[1fr_195px_200px_170px_auto]">
                    <div class="relative md:col-span-2 xl:col-span-1">
                        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-[12px] top-1/2 size-[16px] -translate-y-1/2 text-[#64748b]" />
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="{{ __('admin.queue_search_placeholder') }}"
                            aria-label="{{ __('admin.queue_search_placeholder') }}"
                            class="h-[42px] w-full rounded-[10px] border border-slate-200 bg-slate-50/70 pl-[36px] pr-[14px] text-[13px] font-medium text-[#0f172a] placeholder:text-[#64748b] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                        />
                    </div>

                    <select
                        name="status"
                        aria-label="{{ __('admin.queue_col_status') }}"
                        onchange="this.form.submit()"
                        class="h-[42px] rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="all">{{ __('admin.queue_col_status') }}: {{ __('admin.queue_filter_all_option') }}</option>
                        @foreach ($statusOptions as $statusKey => $opt)
                            <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>
                                {{ $opt['label'] }} ({{ $opt['count'] }})
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="category"
                        aria-label="{{ __('admin.queue_filter_category') }}"
                        onchange="this.form.submit()"
                        class="h-[42px] rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="">{{ __('admin.queue_filter_category') }}: {{ __('admin.queue_filter_all_option') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="priority"
                        aria-label="{{ __('admin.queue_filter_priority') }}"
                        onchange="this.form.submit()"
                        class="h-[42px] rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="">{{ __('admin.queue_filter_priority') }}: {{ __('admin.queue_filter_all_option') }}</option>
                        @foreach (Priority::cases() as $priorityCase)
                            <option value="{{ $priorityCase->value }}" @selected($filters['priority'] === $priorityCase->value)>
                                {{ __('admin.priority_'.$priorityCase->value) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-[8px]">
                        <button
                            type="submit"
                            class="inline-flex h-[42px] items-center justify-center rounded-[10px] bg-[#0f172a] px-[14px] text-[13px] font-bold text-white transition hover:bg-[#1e293b]"
                        >
                            Cari
                        </button>
                        @if ($hasFilters)
                            <a
                                href="{{ route('admin.queue.index') }}"
                                class="inline-flex h-[42px] items-center justify-center rounded-[10px] border border-slate-200 px-[12px] text-[13px] font-bold text-[#475569] transition hover:bg-slate-50"
                            >
                                {{ __('admin.queue_reset_filter') }}
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Table / List --}}
            @if ($aspirations->isEmpty())
                <div class="space-y-[12px] p-[36px] text-center">
                    <p class="text-[14px] font-medium text-[#475569]">{{ __('admin.queue_empty') }}</p>
                    @if ($hasFilters)
                        <a
                            href="{{ route('admin.queue.index') }}"
                            class="inline-flex h-[38px] items-center justify-center rounded-[10px] border border-slate-200 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50"
                        >
                            {{ __('admin.queue_reset_filter') }}
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[12px] font-bold text-[#64748b]">
                                <th class="px-[16px] py-[12px]">{{ __('admin.queue_col_ticket') }}</th>
                                <th class="px-[12px] py-[12px]">{{ __('admin.queue_col_category') }}</th>
                                <th class="px-[12px] py-[12px]">{{ __('admin.queue_col_status') }}</th>
                                <th class="px-[12px] py-[12px]">{{ __('admin.queue_col_sentiment') }}</th>
                                <th class="px-[12px] py-[12px]">{{ __('admin.queue_col_priority') }}</th>
                                <th class="px-[12px] py-[12px]">{{ __('admin.queue_col_sla') }}</th>
                                <th class="px-[16px] py-[12px] text-right">{{ __('admin.queue_col_action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70">
                            @foreach ($aspirations as $aspiration)
                                @php
                                    $sla = SlaStatus::for($aspiration);
                                    $sentiment = $aspiration->effectiveSentiment();
                                    $finalPriority = $aspiration->priority;
                                    $suggestedPriority = $aspiration->priority_suggested;
                                    $detailUrl = Route::has('admin.aspirations.show')
                                        ? route('admin.aspirations.show', $aspiration)
                                        : '#';
                                    $submitterRole = $roleLabels[$aspiration->user?->primaryRole()?->value ?? ''] ?? '';
                                @endphp
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="max-w-[380px] px-[16px] py-[14px] align-top">
                                        <div class="flex items-center gap-[8px]">
                                            <span class="font-mono text-[12px] font-extrabold text-[#0f172a]">
                                                #{{ $aspiration->ticket_code }}
                                            </span>
                                            <span class="text-[11px] font-medium text-[#64748b]">
                                                {{ $aspiration->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M, H.i') }}
                                            </span>
                                        </div>
                                        <p class="mt-[4px] line-clamp-2 text-[13px] font-bold leading-[19px] text-[#020617]">
                                            <a href="{{ $detailUrl }}" class="hover:text-[#c2410c]">
                                                {{ Str::limit($aspiration->memo, 110) }}
                                            </a>
                                        </p>
                                        <p class="mt-[2px] text-[12px] font-medium text-[#64748b]">
                                            {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif
                                        </p>
                                    </td>

                                    <td class="px-[12px] py-[14px] align-top text-[13px] font-semibold text-[#334155]">
                                        {{ $aspiration->category?->name }}
                                    </td>

                                    <td class="px-[12px] py-[14px] align-top">
                                        <x-status-badge :status="$aspiration->status" />
                                    </td>

                                    <td class="px-[12px] py-[14px] align-top text-[13px]">
                                        @if ($sentiment !== null)
                                            <span @class([
                                                'font-semibold',
                                                'text-[#9f1239]' => $sentiment === Sentiment::Negatif,
                                                'text-[#047857]' => $sentiment === Sentiment::Positif,
                                                'text-[#475569]' => $sentiment === Sentiment::Netral,
                                            ])>
                                                {{ __('admin.sentiment_'.$sentiment->value) }}
                                            </span>
                                        @else
                                            <span class="text-[12px] font-medium text-[#64748b]">—</span>
                                        @endif
                                    </td>

                                    <td class="px-[12px] py-[14px] align-top text-[13px]">
                                        @if ($finalPriority !== null)
                                            <span @class([
                                                'font-bold',
                                                'text-[#be123c]' => $finalPriority === Priority::Tinggi,
                                                'text-[#0f172a]' => $finalPriority === Priority::Sedang,
                                                'text-[#475569]' => $finalPriority === Priority::Rendah,
                                            ])>
                                                {{ __('admin.priority_'.$finalPriority->value) }}
                                            </span>
                                        @elseif ($suggestedPriority !== null)
                                            <span class="text-[12px] font-semibold text-[#9a3412]">
                                                {{ __('admin.priority_suggested_prefix') }}: {{ __('admin.priority_'.$suggestedPriority->value) }}
                                            </span>
                                        @else
                                            <span class="text-[12px] font-semibold text-[#9a3412]">
                                                {{ __('admin.priority_unset') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-[12px] py-[14px] align-top">
                                        <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                                    </td>

                                    <td class="px-[16px] py-[14px] text-right align-top">
                                        <a
                                            href="{{ $detailUrl }}"
                                            class="inline-flex h-[34px] items-center justify-center whitespace-nowrap rounded-[8px] border border-slate-200 bg-white px-[12px] text-[12px] font-bold text-[#0f172a] transition hover:border-slate-300 hover:bg-slate-50"
                                        >
                                            {{ __('admin.home_open_detail') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile cards (Figma 350:2) --}}
                <div class="divide-y divide-slate-200/80 md:hidden">
                    @foreach ($aspirations as $aspiration)
                        @php
                            $sla = SlaStatus::for($aspiration);
                            $sentiment = $aspiration->effectiveSentiment();
                            $finalPriority = $aspiration->priority;
                            $suggestedPriority = $aspiration->priority_suggested;
                            $detailUrl = Route::has('admin.aspirations.show')
                                ? route('admin.aspirations.show', $aspiration)
                                : '#';
                            $submitterRole = $roleLabels[$aspiration->user?->primaryRole()?->value ?? ''] ?? '';
                        @endphp
                        <article class="space-y-[10px] p-[16px]">
                            <div class="flex items-center justify-between gap-[8px]">
                                <div class="flex items-center gap-[8px]">
                                    <span class="text-[12px] font-extrabold text-[#0f172a]">#{{ $aspiration->ticket_code }}</span>
                                    <span class="text-[11px] font-medium text-[#64748b]">
                                        {{ $aspiration->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M, H.i') }}
                                    </span>
                                </div>
                                <x-status-badge :status="$aspiration->status" />
                            </div>

                            <h3 class="text-[14px] font-bold leading-[20px] text-[#020617]">
                                {{ Str::limit($aspiration->memo, 100) }}
                            </h3>

                            <p class="text-[12px] font-medium text-[#64748b]">
                                {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif, {{ $aspiration->category?->name }}
                            </p>

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3 text-[12px] font-bold">
                                    @if ($sentiment !== null)
                                        <span @class([
                                            'text-[#be123c]' => $sentiment === Sentiment::Negatif,
                                            'text-[#047857]' => $sentiment === Sentiment::Positif,
                                            'text-[#475569]' => $sentiment === Sentiment::Netral,
                                        ])>
                                            {{ __('admin.sentiment_'.$sentiment->value) }}
                                        </span>
                                    @endif

                                    @if ($finalPriority !== null)
                                        <span class="text-[#0f172a]">{{ __('admin.priority_'.$finalPriority->value) }}</span>
                                    @elseif ($suggestedPriority !== null)
                                        <span class="text-[#854d0e]">{{ __('admin.priority_suggested_prefix') }}: {{ __('admin.priority_'.$suggestedPriority->value) }}</span>
                                    @else
                                        <span class="text-[#854d0e]">{{ __('admin.priority_unset') }}</span>
                                    @endif
                                </div>

                                <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                            </div>

                            <a
                                href="{{ $detailUrl }}"
                                class="inline-flex h-[38px] w-full items-center justify-center rounded-[10px] border border-slate-200/90 bg-white text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50"
                            >
                                {{ __('admin.home_open_detail') }}
                            </a>
                        </article>
                    @endforeach
                </div>

                @if ($aspirations->hasPages())
                    <div class="border-t border-slate-200/80 px-[16px] py-[14px]">
                        {{ $aspirations->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
</x-admin-layout>
