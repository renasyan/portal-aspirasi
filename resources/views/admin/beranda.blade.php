@php
    use App\Enums\AspirationStatus;
    use App\Enums\Priority;
    use App\Enums\Sentiment;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $queueUrl = Route::has('admin.queue.index') ? route('admin.queue.index') : '#';
    $kpiUrl = Route::has('admin.kpi.index') ? route('admin.kpi.index') : '#';
    $accountsUrl = Route::has('admin.accounts.index') ? route('admin.accounts.index') : '#';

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
        {{-- Header --}}
        <div class="flex flex-col gap-[8px] sm:flex-row sm:items-end sm:justify-between">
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

            <p class="shrink-0 text-[13px] font-semibold text-[#64748b]">
                {{ now()->timezone(config('aspirasi.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('l, d M Y') }}
            </p>
        </div>

        {{-- 4 Actionable KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Card 1: Role-Primary Focus --}}
            <a
                href="{{ route('admin.beranda', ['filter' => $isKs ? 'validation' : 'review']) }}"
                class="group flex flex-col justify-between rounded-[14px] border border-[#fed7aa] bg-[#fff7ed]/60 p-5 transition hover:border-[#f97316] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
            >
                <p class="text-[13px] font-bold leading-[18px] text-[#9a3412]">
                    {{ $isKs ? __('admin.home_card_validation_title') : __('admin.home_card_review_title') }}
                </p>
                <div class="mt-3">
                    <p class="flex items-baseline gap-1.5">
                        <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                            {{ $isKs ? $validationCount : $reviewCount }}
                        </span>
                        <span class="text-[13px] font-semibold text-[#9a3412]/80">
                            {{ $isKs ? __('admin.home_card_validation_unit') : __('admin.home_card_review_unit') }}
                        </span>
                    </p>
                    <p class="mt-2 text-[12px] font-medium leading-[16px] text-[#7c2d12]">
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
                    class="group flex flex-col justify-between rounded-[14px] border border-slate-200/90 bg-white p-5 transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Total aspirasi aktif</p>
                    <div class="mt-3">
                        <p class="flex items-baseline gap-1.5">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $activeCount }}
                            </span>
                            <span class="text-[13px] font-medium text-[#64748b]">tiket terbuka</span>
                        </p>
                        <p class="mt-2 text-[12px] font-medium leading-[16px] text-[#64748b]">
                            {{ $followUpCount }} sedang ditindaklanjuti Unit PJ
                        </p>
                    </div>
                </a>
            @else
                <a
                    href="{{ Route::has('admin.queue.index') ? route('admin.queue.index', ['status' => AspirationStatus::InProgress->value]) : $queueUrl }}"
                    class="group flex flex-col justify-between rounded-[14px] border border-slate-200/90 bg-white p-5 transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Perlu tindak lanjut</p>
                    <div class="mt-3">
                        <p class="flex items-baseline gap-1.5">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $followUpCount }}
                            </span>
                            <span class="text-[13px] font-medium text-[#64748b]">disetujui &amp; diproses</span>
                        </p>
                        <p class="mt-2 text-[12px] font-medium leading-[16px] text-[#64748b]">
                            Menunggu progres atau bukti selesai
                        </p>
                    </div>
                </a>
            @endif

            {{-- Card 3: SLA Attention (only urgent surface when > 0) --}}
            <a
                href="{{ route('admin.beranda', ['filter' => 'sla']) }}"
                class="group flex flex-col justify-between rounded-[14px] border p-5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $slaAttentionCount > 0 ? 'border-[#fecdd3] bg-[#fff1f2]/80 hover:border-[#fda4af]' : 'border-slate-200/90 bg-white hover:border-slate-300' }}"
            >
                <p class="text-[13px] font-bold leading-[18px] {{ $slaAttentionCount > 0 ? 'text-[#9f1239]' : 'text-[#475569]' }}">
                    Mendekati / lewat SLA
                </p>
                <div class="mt-3">
                    <p class="flex items-baseline gap-1.5">
                        <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] {{ $slaAttentionCount > 0 ? 'text-[#881337]' : 'text-[#020617]' }}">
                            {{ $slaAttentionCount }}
                        </span>
                        <span class="text-[13px] font-medium {{ $slaAttentionCount > 0 ? 'text-[#9f1239]/80' : 'text-[#64748b]' }}">
                            tiket prioritas
                        </span>
                    </p>
                    <p class="mt-2 text-[12px] font-semibold leading-[16px] {{ $slaAttentionCount > 0 ? 'text-[#be123c]' : 'text-[#047857]' }}">
                        {{ $slaAttentionCount > 0 ? 'Butuh perhatian segera' : 'Seluruh tiket masih aman' }}
                    </p>
                </div>
            </a>

            {{-- Card 4: Role Utility (PJ: Aktivasi Akun, KS: Ketercapaian SLA) --}}
            @if (! $isKs && $accountSummary !== null)
                <a
                    href="{{ $accountsUrl }}"
                    class="group flex flex-col justify-between rounded-[14px] border border-slate-200/90 bg-white p-5 transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Aktivasi akun pengirim</p>
                    <div class="mt-3">
                        <p class="flex items-baseline gap-1.5">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ number_format($accountSummary['rate'], 1, ',', '.') }}%
                            </span>
                            <span class="text-[12px] font-semibold text-[#64748b]">target ≥ 75%</span>
                        </p>
                        <p class="mt-2 text-[12px] font-medium leading-[16px] text-[#64748b]">
                            {{ $accountSummary['aktif'] }} dari {{ $accountSummary['total'] }} akun aktif
                        </p>
                    </div>
                </a>
            @else
                <a
                    href="{{ $kpiUrl }}"
                    class="group flex flex-col justify-between rounded-[14px] border border-slate-200/90 bg-white p-5 transition hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                >
                    <p class="text-[13px] font-bold leading-[18px] text-[#475569]">Ketercapaian SLA</p>
                    <div class="mt-3">
                        <p class="flex items-baseline gap-1.5">
                            <span class="tabular-nums text-[32px] font-extrabold leading-[36px] tracking-[-0.8px] text-[#020617]">
                                {{ $slaComplianceRate !== null ? number_format($slaComplianceRate, 1, ',', '.').'%' : '—' }}
                            </span>
                            <span class="text-[12px] font-semibold text-[#64748b]">target ≥ 85%</span>
                        </p>
                        <p class="mt-2 text-[12px] font-medium leading-[16px] text-[#64748b]">
                            {{ $resolvedOnTime }} dari {{ $resolvedTotal }} selesai tepat waktu
                        </p>
                    </div>
                </a>
            @endif
        </div>

        {{-- Main 2-Column Command Center Workspace --}}
        @php
            $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
            $newestQueueUrl = Route::has('admin.queue.index')
                ? route('admin.queue.index', ['sort' => 'date', 'dir' => 'desc'])
                : $queueUrl;
            $slaQueueUrl = Route::has('admin.queue.index')
                ? route('admin.queue.index', ['quick' => 'overdue'])
                : $queueUrl;
        @endphp

        <div class="grid grid-cols-1 gap-[24px] xl:grid-cols-12 xl:items-start">
            {{-- Left Column (8 cols): Aspirasi Terbaru --}}
            <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)] lg:p-[24px] xl:col-span-8">
                <div class="space-y-[14px]">
                    <div class="flex flex-wrap items-end justify-between gap-[12px]">
                        <div>
                            <div class="flex flex-wrap items-center gap-[8px]">
                                <h2 class="text-[16px] font-extrabold leading-[22px] text-[#020617]">
                                    Aspirasi terbaru
                                </h2>
                                <span @class([
                                    'inline-flex items-center rounded-[8px] border px-[8px] py-[2px] text-[12px] font-bold',
                                    'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412]' => $todayCount > 0,
                                    'border-slate-200 bg-slate-50 text-[#475569]' => $todayCount === 0,
                                ])>
                                    {{ $todayCount }} masuk hari ini
                                </span>
                            </div>
                            <p class="mt-[2px] text-[13px] font-medium text-[#64748b]">
                                Diurutkan dari aspirasi yang paling baru masuk dari pengirim.
                            </p>
                        </div>

                        <a
                            href="{{ $newestQueueUrl }}"
                            class="inline-flex h-[36px] shrink-0 items-center rounded-[10px] border border-slate-200 bg-white px-3.5 text-[13px] font-bold text-[#0f172a] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            Lihat antrean lengkap
                        </a>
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
                @if ($latestItems->isEmpty())
                    <div class="mt-[16px] rounded-[14px] border border-dashed border-slate-200 bg-slate-50/70 px-[16px] py-[36px] text-center">
                        <x-heroicon-o-check-circle class="mx-auto size-[28px] text-[#10b981]" />
                        <p class="mt-[8px] text-[14px] font-semibold text-[#475569]">
                            {{ __('admin.home_empty') }}
                        </p>
                    </div>
                @else
                    <div class="mt-[16px] divide-y divide-slate-200/80 border-t border-slate-200/80">
                        @foreach ($latestItems as $item)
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
                                $createdTime = $aspiration->created_at?->timezone($timezone);
                                $isToday = $createdTime !== null && $createdTime->greaterThanOrEqualTo($todayStart);
                            @endphp

                            <a
                                href="{{ $detailUrl }}"
                                class="group -mx-2 block rounded-[10px] px-2 py-4 transition hover:bg-slate-50/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 md:flex md:items-start md:justify-between md:gap-6"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                        <span class="font-mono text-[12px] font-extrabold tracking-[0.2px] text-[#0f172a]">
                                            #{{ $aspiration->ticket_code }}
                                        </span>
                                        @if ($isToday)
                                            <span class="rounded-[6px] bg-[#fff7ed] px-[6px] py-[1px] text-[11px] font-bold text-[#c2410c]">
                                                Hari ini
                                            </span>
                                        @endif
                                        <span class="text-[12px] font-medium text-[#64748b]">
                                            {{ $createdTime?->locale('id')->translatedFormat('d M Y, H.i') }} WIB
                                        </span>
                                        <span class="hidden text-slate-300 md:inline" aria-hidden="true">·</span>
                                        <span class="hidden text-[12px] font-medium text-[#64748b] md:inline">
                                            {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif, {{ $aspiration->category?->name }}
                                        </span>
                                    </div>

                                    <h3 class="mt-1.5 text-[15px] font-bold leading-[22px] text-[#020617] group-hover:text-[#c2410c]">
                                        {{ Str::limit($aspiration->memo, 130) }}
                                    </h3>

                                    <p class="mt-1 text-[13px] font-medium text-[#64748b] md:hidden">
                                        {{ $aspiration->user?->name }}@if ($submitterRole !== '') ({{ $submitterRole }})@endif, {{ $aspiration->category?->name }}
                                    </p>

                                    <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                        <x-status-badge :status="$aspiration->status" />

                                        <span class="flex flex-wrap items-center gap-3 text-[12px]">
                                            @if ($priority !== null)
                                                <span @class([
                                                    'font-bold',
                                                    'text-[#be123c]' => $priority === Priority::Tinggi,
                                                    'text-[#0f172a]' => $priority === Priority::Sedang,
                                                    'text-[#475569]' => $priority === Priority::Rendah,
                                                ])>
                                                    {{ __('admin.priority_'.$priority->value) }}
                                                </span>
                                            @else
                                                <span class="font-semibold text-[#9a3412]">
                                                    {{ __('admin.priority_unset') }}
                                                </span>
                                            @endif

                                            @if ($sentiment !== null)
                                                <span @class([
                                                    'font-medium',
                                                    'text-[#9f1239]' => $sentiment === Sentiment::Negatif,
                                                    'text-[#047857]' => $sentiment === Sentiment::Positif,
                                                    'text-[#475569]' => $sentiment === Sentiment::Netral,
                                                ])>
                                                    {{ __('admin.sentiment_'.$sentiment->value) }}
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-3 shrink-0 md:mt-0">
                                    <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Column (4 cols, sticky): Prioritas Lewat SLA --}}
            <aside class="space-y-[16px] xl:col-span-4 xl:sticky xl:top-[96px]">
                <div class="rounded-[16px] border border-slate-200 bg-white p-[18px] shadow-[0_2px_10px_rgba(15,23,42,0.04)] lg:p-[20px]">
                    <div class="flex items-center justify-between gap-[10px]">
                        <div>
                            <h2 class="text-[15px] font-extrabold leading-[20px] text-[#020617]">
                                Prioritas lewat SLA
                            </h2>
                            <p class="mt-[2px] text-[12px] font-medium text-[#64748b]">
                                Diurutkan dari keterlambatan SLA paling mendesak.
                            </p>
                        </div>
                        @if ($overdueSlaCount > 0)
                            <a
                                href="{{ $slaQueueUrl }}"
                                class="inline-flex h-[32px] shrink-0 items-center rounded-[9px] border border-slate-200 bg-white px-2.5 text-[12px] font-bold text-[#0f172a] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                            >
                                Lihat semua
                            </a>
                        @endif
                    </div>

                    @if ($urgentSlaItems->isEmpty())
                        <div class="mt-[14px] rounded-[12px] border border-dashed border-slate-200 bg-slate-50/70 px-[14px] py-[24px] text-center">
                            <x-heroicon-o-check-circle class="mx-auto size-[24px] text-[#10b981]" />
                            <p class="mt-[6px] text-[13px] font-semibold text-[#475569]">
                                Semua tiket aktif masih dalam batas SLA.
                            </p>
                        </div>
                    @else
                        <div class="mt-[14px] divide-y divide-slate-200/80 border-t border-slate-200/80">
                            @foreach ($urgentSlaItems as $urgent)
                                @php
                                    /** @var \App\Models\Aspiration $urgentAsp */
                                    $urgentAsp = $urgent['aspiration'];
                                    /** @var \App\Support\SlaStatus $urgentSla */
                                    $urgentSla = $urgent['sla'];
                                    $urgentDetailUrl = Route::has('admin.aspirations.show')
                                        ? route('admin.aspirations.show', $urgentAsp)
                                        : $slaQueueUrl;
                                    $daysLate = abs((int) ($urgentSla->remainingWorkingDays ?? 0));
                                    $overdueLabel = $daysLate > 0 ? "Telat {$daysLate} hari" : 'Telat hari ini';
                                @endphp
                                <a
                                    href="{{ $urgentDetailUrl }}"
                                    class="group block py-3 transition hover:bg-slate-50/80 -mx-2 rounded-[10px] px-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                                >
                                    <span class="font-mono text-[11.5px] font-extrabold text-[#334155]">
                                        #{{ $urgentAsp->ticket_code }}
                                    </span>
                                    <p class="mt-1 line-clamp-2 text-[13px] font-bold leading-[18px] text-[#020617] group-hover:text-[#c2410c]">
                                        {{ Str::limit($urgentAsp->memo, 90) }}
                                    </p>
                                    <div class="mt-1.5 flex items-center justify-between gap-2">
                                        <span class="truncate text-[11.5px] font-medium text-[#64748b]">
                                            {{ $urgentAsp->category?->name ?? '—' }}
                                        </span>
                                        <span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-[8px] border border-[#fecdd3] bg-[#fff1f2] px-[10px] py-[2px] text-[11px] font-bold leading-[16.5px] text-[#be123c]">
                                            {{ $overdueLabel }}
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Kesehatan SLA Penyelesaian (khusus PJ; di KS sudah tampil pada kartu KPI atas) --}}
                @if (! $isKs)
                    <div class="rounded-[14px] border border-slate-200/90 bg-white p-[18px]">
                        <div class="flex items-center justify-between gap-[8px]">
                            <h2 class="text-[14px] font-extrabold text-[#020617]">Ketercapaian SLA selesai</h2>
                            <span class="text-[12px] font-semibold text-[#475569]">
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

                        <div class="mt-[8px] h-[6px] w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full {{ ($slaComplianceRate ?? 0) >= 85 ? 'bg-[#10b981]' : 'bg-[#f97316]' }}"
                                style="width: {{ min(100, max(0, (int) round($slaComplianceRate ?? 0))) }}%"
                            ></div>
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </section>
</x-admin-layout>
