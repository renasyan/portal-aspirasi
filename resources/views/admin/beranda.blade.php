@php
    use App\Enums\AspirationStatus;
    use App\Enums\Priority;
    use App\Enums\Sentiment;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $queueUrl = Route::has('admin.queue.index') ? route('admin.queue.index') : '#';
    $kpiUrl = Route::has('admin.kpi.index') ? route('admin.kpi.index') : '#';
    $accountsUrl = Route::has('admin.accounts.index') ? route('admin.accounts.index') : '#';

    $segmentTotal = max(1, $reviewCount + $validationCount + $followUpCount);
    $reviewPercent = (int) round(($reviewCount / $segmentTotal) * 100);
    $validationPercent = (int) round(($validationCount / $segmentTotal) * 100);
    $followUpPercent = max(0, 100 - $reviewPercent - $validationPercent);

    $roleLabels = [
        'siswa' => 'Siswa',
        'ortu' => 'Orang tua',
        'guru' => 'Guru',
    ];

    $filterCounts = [
        'all' => $activeCount,
        'review' => $reviewCount,
        'validation' => $validationCount,
        'sla' => $slaAttentionCount,
    ];
@endphp

<x-admin-layout :title="__('auth.admin_home_title')" active-nav="beranda">
    <section class="space-y-[24px]">
        {{-- Header & Primary CTAs --}}
        <div class="flex flex-col gap-[16px] sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="flex flex-wrap items-baseline gap-[8px]">
                    <span class="text-[28px] font-extrabold leading-[32px] tracking-[-0.7px] text-[#020617]">
                        {{ __('portal.admin_heading_prefix') }}
                    </span>
                    <span class="-rotate-1 font-display text-[34px] font-bold leading-[34px] text-[#c2410c]">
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
                    class="inline-flex h-[44px] items-center justify-center gap-[6px] rounded-[12px] border border-slate-200 bg-white px-[16px] text-[14px] font-bold leading-[20px] text-[#1e293b] shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-chart-bar class="size-[17px] text-[#64748b]" />
                    <span>{{ __('admin.home_cta_kpi') }}</span>
                </a>
                <a
                    href="{{ $queueUrl }}"
                    class="inline-flex h-[44px] items-center justify-center gap-[6px] rounded-[12px] bg-[#f97316] px-[18px] text-[14px] font-extrabold leading-[20px] text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2"
                >
                    <span>{{ __('admin.home_cta_queue') }}</span>
                    <x-heroicon-o-arrow-right class="size-[16px]" />
                </a>
            </div>
        </div>

        {{-- 4 Actionable KPI Cards --}}
        <div class="grid grid-cols-1 gap-[14px] sm:grid-cols-2 xl:grid-cols-4">
            {{-- Card 1: Role-Primary Focus (Sunny Yellow) --}}
            <a
                href="{{ route('admin.beranda', ['filter' => $isKs ? 'validation' : 'review']) }}"
                class="group flex flex-col justify-between rounded-[16px] border border-[#fde047] bg-[#fef9c3] p-[18px] shadow-[0_2px_10px_rgba(180,83,9,0.08)] transition hover:-translate-y-[1px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <p class="text-[13px] font-bold leading-[18px] text-[#854d0e]">
                        {{ $isKs ? __('admin.home_card_validation_title') : __('admin.home_card_review_title') }}
                    </p>
                    <span class="flex size-[32px] items-center justify-center rounded-[10px] bg-[#fde68a]/80 text-[#92400e]">
                        <x-heroicon-o-inbox-arrow-down class="size-[17px]" />
                    </span>
                </div>
                <div class="mt-[10px]">
                    <p class="flex items-baseline gap-[6px]">
                        <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                            {{ $isKs ? $validationCount : $reviewCount }}
                        </span>
                        <span class="text-[13px] font-semibold text-[#451a03]/80">
                            {{ $isKs ? __('admin.home_card_validation_unit') : __('admin.home_card_review_unit') }}
                        </span>
                    </p>
                    <p class="mt-[6px] text-[12px] font-semibold leading-[16px] text-[#92400e]">
                        @if ($isKs)
                            {{ __('admin.home_card_validation_hint') }}
                        @else
                            Batas pengecekan awal 24 jam kerja
                        @endif
                    </p>
                </div>
            </a>

            {{-- Card 2: Follow-up / Active --}}
            @if ($isKs)
                <a
                    href="{{ $queueUrl }}"
                    class="group flex flex-col justify-between rounded-[16px] border border-slate-200 bg-white p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.04)] transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <div class="flex items-center justify-between gap-[8px]">
                        <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Total aspirasi aktif</p>
                        <span class="flex size-[32px] items-center justify-center rounded-[10px] bg-sky-50 text-[#0284c7]">
                            <x-heroicon-o-queue-list class="size-[17px]" />
                        </span>
                    </div>
                    <div class="mt-[10px]">
                        <p class="flex items-baseline gap-[6px]">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $activeCount }}
                            </span>
                            <span class="text-[13px] font-medium text-[#64748b]">tiket terbuka</span>
                        </p>
                        <p class="mt-[6px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                            {{ $followUpCount }} sedang ditindaklanjuti Unit PJ
                        </p>
                    </div>
                </a>
            @else
                <a
                    href="{{ Route::has('admin.queue.index') ? route('admin.queue.index', ['status' => AspirationStatus::InProgress->value]) : $queueUrl }}"
                    class="group flex flex-col justify-between rounded-[16px] border border-slate-200 bg-white p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.04)] transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <div class="flex items-center justify-between gap-[8px]">
                        <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Perlu tindak lanjut</p>
                        <span class="flex size-[32px] items-center justify-center rounded-[10px] bg-sky-50 text-[#0284c7]">
                            <x-heroicon-o-wrench-screwdriver class="size-[17px]" />
                        </span>
                    </div>
                    <div class="mt-[10px]">
                        <p class="flex items-baseline gap-[6px]">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $followUpCount }}
                            </span>
                            <span class="text-[13px] font-medium text-[#64748b]">disetujui &amp; diproses</span>
                        </p>
                        <p class="mt-[6px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                            Menunggu progres atau bukti selesai
                        </p>
                    </div>
                </a>
            @endif

            {{-- Card 3: SLA Attention --}}
            <a
                href="{{ route('admin.beranda', ['filter' => 'sla']) }}"
                class="group flex flex-col justify-between rounded-[16px] border p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.04)] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $slaAttentionCount > 0 ? 'border-[#fecdd3] bg-[#fff1f2]/70 hover:border-[#fda4af]' : 'border-[#a7f3d0] bg-[#ecfdf5]/70 hover:border-[#6ee7b7]' }}"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <p class="text-[13px] font-bold leading-[18px] {{ $slaAttentionCount > 0 ? 'text-[#9f1239]' : 'text-[#065f46]' }}">
                        Mendekati / lewat SLA
                    </p>
                    <span class="flex size-[32px] items-center justify-center rounded-[10px] {{ $slaAttentionCount > 0 ? 'bg-[#ffe4e6] text-[#be123c]' : 'bg-[#d1fae5] text-[#047857]' }}">
                        <x-heroicon-o-clock class="size-[17px]" />
                    </span>
                </div>
                <div class="mt-[10px]">
                    <p class="flex items-baseline gap-[6px]">
                        <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] {{ $slaAttentionCount > 0 ? 'text-[#881337]' : 'text-[#064e3b]' }}">
                            {{ $slaAttentionCount }}
                        </span>
                        <span class="text-[13px] font-medium {{ $slaAttentionCount > 0 ? 'text-[#9f1239]/80' : 'text-[#065f46]/80' }}">
                            tiket prioritas
                        </span>
                    </p>
                    <p class="mt-[6px] text-[12px] font-semibold leading-[16px] {{ $slaAttentionCount > 0 ? 'text-[#be123c]' : 'text-[#047857]' }}">
                        {{ $slaAttentionCount > 0 ? 'Butuh perhatian segera' : 'Seluruh tiket masih aman' }}
                    </p>
                </div>
            </a>

            {{-- Card 4: Role Utility (PJ: Aktivasi Akun, KS: Ketercapaian SLA) --}}
            @if (! $isKs && $accountSummary !== null)
                <a
                    href="{{ $accountsUrl }}"
                    class="group flex flex-col justify-between rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.03)] transition hover:border-[#5eead4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <div class="flex items-center justify-between gap-[8px]">
                        <p class="text-[13px] font-bold leading-[18px] text-[#115e59]">Aktivasi akun pengirim</p>
                        <span class="flex size-[32px] items-center justify-center rounded-[10px] bg-white text-[#0f766e] border border-[#99f6e4]">
                            <x-heroicon-o-users class="size-[17px]" />
                        </span>
                    </div>
                    <div class="mt-[10px]">
                        <p class="flex items-baseline gap-[6px]">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ number_format($accountSummary['rate'], 1, ',', '.') }}%
                            </span>
                            <span class="text-[12px] font-bold text-[#0f766e]">target ≥ 75%</span>
                        </p>
                        <p class="mt-[6px] text-[12px] font-semibold leading-[16px] text-[#134e4a]">
                            @if ($accountSummary['menunggu'] > 0)
                                {{ $accountSummary['menunggu'] }} akun menunggu diaktifkan
                            @else
                                {{ $accountSummary['aktif'] }} dari {{ $accountSummary['total'] }} akun aktif
                            @endif
                        </p>
                    </div>
                </a>
            @else
                <a
                    href="{{ $kpiUrl }}"
                    class="group flex flex-col justify-between rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.03)] transition hover:border-[#5eead4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <div class="flex items-center justify-between gap-[8px]">
                        <p class="text-[13px] font-bold leading-[18px] text-[#115e59]">Ketercapaian SLA</p>
                        <span class="flex size-[32px] items-center justify-center rounded-[10px] bg-white text-[#0f766e] border border-[#99f6e4]">
                            <x-heroicon-o-check-badge class="size-[17px]" />
                        </span>
                    </div>
                    <div class="mt-[10px]">
                        <p class="flex items-baseline gap-[6px]">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $slaComplianceRate !== null ? number_format($slaComplianceRate, 1, ',', '.').'%' : '—' }}
                            </span>
                            <span class="text-[12px] font-bold text-[#0f766e]">target ≥ 85%</span>
                        </p>
                        <p class="mt-[6px] text-[12px] font-semibold leading-[16px] text-[#134e4a]">
                            {{ $resolvedOnTime }} dari {{ $resolvedTotal }} selesai tepat waktu
                        </p>
                    </div>
                </a>
            @endif
        </div>

        {{-- Main 2-Column Command Center Workspace --}}
        <div class="grid grid-cols-1 gap-[24px] xl:grid-cols-12 xl:items-start">
            {{-- Left Column (8 cols): Antrean Tugas Prioritas Hari Ini --}}
            <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)] lg:p-[24px] xl:col-span-8">
                <div class="space-y-[14px]">
                    <div>
                        <h2 class="text-[16px] font-extrabold leading-[22px] text-[#020617]">
                            {{ __('admin.home_priority_title') }}
                        </h2>
                        <p class="mt-[2px] text-[13px] font-medium text-[#64748b]">
                            {{ __('admin.home_priority_subtitle') }}
                        </p>
                    </div>

                    {{-- Filter pills with live counts --}}
                    <div class="flex flex-wrap items-center gap-[8px]">
                        @foreach ([
                            'all' => __('admin.home_filter_all'),
                            'review' => __('admin.home_filter_review'),
                            'validation' => __('admin.home_filter_validation'),
                            'sla' => __('admin.home_filter_sla'),
                        ] as $key => $label)
                            <a
                                href="{{ route('admin.beranda', $key === 'all' ? [] : ['filter' => $key]) }}"
                                class="inline-flex h-[36px] items-center gap-[6px] rounded-[10px] border px-[12px] text-[13px] font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 {{ $activeFilter === $key ? 'border-[#f97316] bg-[#fff7ed] text-[#9a3412]' : 'border-slate-200 bg-white text-[#475569] hover:border-slate-300 hover:bg-slate-50' }}"
                            >
                                <span>{{ $label }}</span>
                                <span class="rounded-[6px] px-[6px] py-[1px] font-mono text-[11px] font-bold {{ $activeFilter === $key ? 'bg-[#fed7aa]/70 text-[#9a3412]' : 'bg-slate-100 text-[#475569]' }}">
                                    {{ $filterCounts[$key] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Ticket list --}}
                @if ($priorityItems->isEmpty())
                    <div class="mt-[16px] rounded-[14px] border border-dashed border-slate-200 bg-slate-50/70 px-[16px] py-[36px] text-center">
                        <x-heroicon-o-check-circle class="mx-auto size-[28px] text-[#10b981]" />
                        <p class="mt-[8px] text-[14px] font-semibold text-[#475569]">
                            {{ __('admin.home_empty') }}
                        </p>
                    </div>
                @else
                    <div class="mt-[16px] divide-y divide-slate-200/80 border-t border-slate-200/80">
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

                                $actionLabel = match (true) {
                                    $aspiration->status === AspirationStatus::Pending && $aspiration->forwarded_at === null => $isKs ? 'Menunggu PJ' : 'Cek ulang',
                                    $aspiration->status === AspirationStatus::Pending && $aspiration->forwarded_at !== null => $isKs ? 'Validasi' : __('admin.home_open_detail'),
                                    default => $isKs ? __('admin.home_open_detail') : 'Tindak lanjuti',
                                };
                            @endphp

                            <article class="py-[16px] transition hover:bg-slate-50/60 md:-mx-[12px] md:flex md:items-center md:justify-between md:gap-[20px] md:rounded-[12px] md:px-[12px] md:py-[14px]">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-[8px] md:justify-start">
                                        <span class="font-mono text-[12px] font-extrabold tracking-[0.2px] text-[#0f172a]">
                                            #{{ $aspiration->ticket_code }}
                                        </span>
                                        <div class="md:hidden">
                                            <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                                        </div>
                                        <span class="hidden text-slate-300 md:inline" aria-hidden="true">·</span>
                                        <span class="hidden text-[12px] font-medium text-[#64748b] md:inline">
                                            {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif · {{ $aspiration->category?->name }}
                                        </span>
                                    </div>

                                    <h3 class="mt-[5px] text-[15px] font-bold leading-[22px] text-[#020617]">
                                        <a
                                            href="{{ $detailUrl }}"
                                            class="hover:text-[#c2410c] focus-visible:outline-none focus-visible:underline"
                                        >
                                            {{ Str::limit($aspiration->memo, 130) }}
                                        </a>
                                    </h3>

                                    <p class="mt-[2px] text-[13px] font-medium text-[#64748b] md:hidden">
                                        {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif
                                        · {{ $aspiration->category?->name }}
                                    </p>

                                    <div class="mt-[8px] flex flex-wrap items-center gap-[6px]">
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
                                </div>

                                <div class="mt-[12px] flex shrink-0 flex-col items-stretch gap-[8px] md:mt-0 md:items-end">
                                    <div class="hidden md:block">
                                        <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                                    </div>
                                    <a
                                        href="{{ $detailUrl }}"
                                        class="inline-flex h-[40px] w-full items-center justify-center gap-[6px] rounded-[10px] border border-slate-200 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 md:h-[36px] md:w-auto md:px-[14px]"
                                    >
                                        <span>{{ $actionLabel }}</span>
                                        <x-heroicon-o-chevron-right class="hidden size-[14px] text-[#64748b] md:inline" />
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                {{-- Footer --}}
                <div class="mt-[16px] flex flex-wrap items-center justify-between gap-[12px] border-t border-slate-200/80 pt-[14px]">
                    <p class="text-[13px] font-medium text-[#64748b]">
                        {{ __('admin.home_showing_count', ['shown' => $priorityItems->count(), 'total' => $activeCount]) }}
                    </p>

                    <a
                        href="{{ $queueUrl }}"
                        class="inline-flex h-[38px] items-center gap-[6px] rounded-[10px] border border-slate-200 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                    >
                        <span>{{ __('admin.home_see_full_queue', ['count' => $activeCount]) }}</span>
                        <x-heroicon-o-chevron-right class="size-[15px]" />
                    </a>
                </div>
            </div>

            {{-- Right Column (4 cols, sticky): Beban Aktif, Kesehatan Layanan, & Kategori Terbanyak --}}
            <aside class="space-y-[18px] xl:col-span-4 xl:sticky xl:top-[96px]">
                {{-- Distribusi Beban Aktif --}}
                <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                    <div class="flex items-baseline justify-between gap-[8px]">
                        <h2 class="text-[14px] font-extrabold text-[#020617]">Beban aspirasi aktif</h2>
                        <span class="font-mono text-[13px] font-extrabold text-[#020617]">{{ $activeCount }} tiket</span>
                    </div>

                    <div class="mt-[12px] flex h-[10px] w-full gap-[4px] overflow-hidden rounded-full bg-slate-100">
                        @if ($reviewCount > 0)
                            <div class="h-full rounded-full bg-[#f97316]" style="width: {{ max(8, $reviewPercent) }}%"></div>
                        @endif
                        @if ($validationCount > 0)
                            <div class="h-full rounded-full bg-[#0284c7]" style="width: {{ max(8, $validationPercent) }}%"></div>
                        @endif
                        @if ($followUpCount > 0)
                            <div class="h-full rounded-full bg-[#10b981]" style="width: {{ max(8, $followUpPercent) }}%"></div>
                        @endif
                    </div>

                    <dl class="mt-[14px] space-y-[8px] text-[13px]">
                        <div class="flex items-center justify-between">
                            <dt class="inline-flex items-center gap-[8px] font-medium text-[#475569]">
                                <span class="size-[8px] rounded-full bg-[#f97316]"></span>
                                <span>{{ __('admin.home_legend_review') }}</span>
                            </dt>
                            <dd class="font-mono font-bold text-[#020617]">{{ $reviewCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="inline-flex items-center gap-[8px] font-medium text-[#475569]">
                                <span class="size-[8px] rounded-full bg-[#0284c7]"></span>
                                <span>{{ __('admin.home_legend_validation') }}</span>
                            </dt>
                            <dd class="font-mono font-bold text-[#020617]">{{ $validationCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="inline-flex items-center gap-[8px] font-medium text-[#475569]">
                                <span class="size-[8px] rounded-full bg-[#10b981]"></span>
                                <span>Tindak lanjut lapangan</span>
                            </dt>
                            <dd class="font-mono font-bold text-[#020617]">{{ $followUpCount }}</dd>
                        </div>
                    </dl>

                    {{-- Active Sentiment Snapshot --}}
                    <div class="mt-[14px] border-t border-slate-200/80 pt-[12px]">
                        <p class="text-[11.5px] font-bold text-[#64748b]">Sentimen tiket aktif</p>
                        <div class="mt-[8px] grid grid-cols-3 gap-[6px] text-center">
                            <div class="rounded-[10px] border border-[#fecdd3] bg-[#fff1f2] px-[8px] py-[6px]">
                                <p class="font-mono text-[15px] font-extrabold text-[#be123c]">{{ $activeSentiments['negatif'] }}</p>
                                <p class="text-[11px] font-semibold text-[#9f1239]">Negatif</p>
                            </div>
                            <div class="rounded-[10px] border border-slate-200 bg-slate-50 px-[8px] py-[6px]">
                                <p class="font-mono text-[15px] font-extrabold text-[#334155]">{{ $activeSentiments['netral'] }}</p>
                                <p class="text-[11px] font-semibold text-[#475569]">Netral</p>
                            </div>
                            <div class="rounded-[10px] border border-[#a7f3d0] bg-[#ecfdf5] px-[8px] py-[6px]">
                                <p class="font-mono text-[15px] font-extrabold text-[#047857]">{{ $activeSentiments['positif'] }}</p>
                                <p class="text-[11px] font-semibold text-[#065f46]">Positif</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kategori Terbanyak (Aktif) --}}
                <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between gap-[8px]">
                        <h2 class="text-[14px] font-extrabold text-[#020617]">Kategori aktif terbanyak</h2>
                        <a href="{{ $queueUrl }}" class="text-[12px] font-bold text-[#c2410c] hover:text-[#9a3412]">
                            Semua
                        </a>
                    </div>

                    @if ($topCategories->isEmpty())
                        <p class="mt-[12px] text-[13px] font-medium text-[#64748b]">
                            Belum ada aspirasi aktif saat ini.
                        </p>
                    @else
                        @php $maxCatCount = max(1, (int) $topCategories->max('count')); @endphp
                        <ul class="mt-[12px] space-y-[10px]">
                            @foreach ($topCategories as $cat)
                                @php
                                    $barPct = (int) round(($cat['count'] / $maxCatCount) * 100);
                                    $catHref = Route::has('admin.queue.index')
                                        ? route('admin.queue.index', ['category' => $cat['id']])
                                        : $queueUrl;
                                @endphp
                                <li>
                                    <a
                                        href="{{ $catHref }}"
                                        class="group block rounded-[10px] p-[6px] -mx-[6px] transition hover:bg-slate-50"
                                    >
                                        <div class="flex items-center justify-between gap-[8px] text-[12.5px]">
                                            <span class="truncate font-semibold text-[#334155] group-hover:text-[#020617]">
                                                {{ $cat['name'] }}
                                            </span>
                                            <span class="shrink-0 font-mono font-bold text-[#020617]">
                                                {{ $cat['count'] }}
                                            </span>
                                        </div>
                                        <div class="mt-[5px] h-[6px] w-full overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-[#f97316]" style="width: {{ max(10, $barPct) }}%"></div>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Kesehatan SLA Penyelesaian --}}
                <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between gap-[8px]">
                        <h2 class="text-[14px] font-extrabold text-[#020617]">Ketercapaian SLA selesai</h2>
                        <span class="rounded-[6px] bg-slate-100 px-[8px] py-[2px] text-[11px] font-bold text-[#475569]">
                            Target ≥ 85%
                        </span>
                    </div>

                    <div class="mt-[10px] flex items-baseline justify-between">
                        <p class="tabular-nums text-[24px] font-extrabold text-[#020617]">
                            {{ $slaComplianceRate !== null ? number_format($slaComplianceRate, 1, ',', '.').'%' : '—' }}
                        </p>
                        <p class="text-[12px] font-medium text-[#64748b]">
                            {{ $resolvedOnTime }} / {{ $resolvedTotal }} tepat waktu
                        </p>
                    </div>

                    <div class="mt-[8px] h-[8px] w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full {{ ($slaComplianceRate ?? 0) >= 85 ? 'bg-[#10b981]' : 'bg-[#f97316]' }}"
                            style="width: {{ min(100, max(0, (int) round($slaComplianceRate ?? 0))) }}%"
                        ></div>
                    </div>
                </div>
            </aside>
        </div>
    </section>
</x-admin-layout>
