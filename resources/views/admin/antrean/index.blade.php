@php
    use App\Enums\AspirationStatus;
    use App\Enums\Priority;
    use App\Enums\Sentiment;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $isApresiasiTab = $filters['type'] === 'apresiasi';

    $hasFilters = $filters['type'] !== 'all'
        || $filters['quick'] !== ''
        || $filters['status'] !== 'all'
        || $filters['category'] !== null
        || $filters['priority'] !== ''
        || $filters['period'] !== ''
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

    $periodOptions = [
        '7d' => '7 hari terakhir',
        '30d' => '30 hari terakhir',
        'month' => 'Bulan ini',
        'semester' => '6 bulan terakhir',
    ];

    $baseQuery = array_filter([
        'type' => $filters['type'] !== 'all' ? $filters['type'] : null,
        'quick' => $filters['quick'] !== '' ? $filters['quick'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
        'category' => $filters['category'],
        'priority' => $filters['priority'] !== '' ? $filters['priority'] : null,
        'period' => $filters['period'] !== '' ? $filters['period'] : null,
        'sla' => $filters['sla'] ? 'attention' : null,
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'sort' => $filters['sort'] !== 'urgency' ? $filters['sort'] : null,
        'dir' => $filters['dir'] !== 'asc' ? $filters['dir'] : null,
        'per_page' => $filters['per_page'] !== 15 ? $filters['per_page'] : null,
    ], fn ($v) => $v !== null);

    $sortUrl = function (string $col) use ($baseQuery, $filters): string {
        $nextDir = ($filters['sort'] === $col && $filters['dir'] === 'asc') ? 'desc' : 'asc';
        return route('admin.queue.index', array_merge($baseQuery, [
            'sort' => $col,
            'dir' => $nextDir,
            'page' => null,
        ]));
    };

    $quickCardUrl = function (string $key) use ($baseQuery, $filters): string {
        $params = $baseQuery;
        unset($params['sla'], $params['page']);
        if ($filters['quick'] === $key) {
            unset($params['quick']);
        } else {
            $params['quick'] = $key;
        }
        return route('admin.queue.index', $params);
    };

    // Prepare drawer payloads for current page items
    $pageIds = [];
    $drawerItems = [];
    foreach ($aspirations as $row) {
        /** @var \App\Models\Aspiration $a */
        $a = $row['aspiration'];
        /** @var \App\Support\SlaStatus $sla */
        $sla = $row['sla'];
        $pageIds[] = $a->id;

        $effSentiment = $a->effectiveSentiment();
        $submitterRole = $roleLabels[$a->user?->primaryRole()?->value ?? ''] ?? '';

        $drawerItems[$a->id] = [
            'id' => $a->id,
            'ticket_code' => $a->ticket_code,
            'memo' => $a->memo,
            'category' => $a->category?->name ?? '—',
            'location' => $a->location ?: '—',
            'submitter' => trim(($a->user?->name ?? '—').($submitterRole !== '' ? " ({$submitterRole})" : '')),
            'created_at' => $a->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i').' WIB',
            'status_label' => $a->status->label(),
            'sentiment_label' => $effSentiment !== null ? __('admin.sentiment_'.$effSentiment->value) : 'Belum diklasifikasi',
            'priority_label' => $a->priority !== null
                ? __('admin.priority_'.$a->priority->value)
                : ($a->priority_suggested !== null ? 'Saran: '.__('admin.priority_'.$a->priority_suggested->value) : __('admin.priority_unset')),
            'sla_label' => str_replace(' · ', ', ', $sla->label),
            'sla_state' => $sla->state,
            'is_appreciation' => (bool) $a->is_appreciation,
            'can_quick_appreciate' => $isPj
                && $a->status === AspirationStatus::Pending
                && ! $a->isForwarded()
                && $effSentiment === Sentiment::Positif,
            'detail_url' => Route::has('admin.aspirations.show') ? route('admin.aspirations.show', $a) : '#',
            'appreciate_url' => route('admin.aspirations.appreciate', $a),
        ];
    }
@endphp

<x-admin-layout :title="__('admin.queue_title')" active-nav="antrean">
    <section
        x-data="{
            selectedIds: [],
            pageIds: @js($pageIds),
            drawerItems: @js($drawerItems),
            activeTicketId: null,
            bulkAction: 'priority',
            get activeTicket() {
                return this.activeTicketId !== null ? (this.drawerItems[this.activeTicketId] ?? null) : null;
            },
            toggleAll() {
                if (this.allSelected()) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.pageIds];
                }
            },
            allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
            },
            openDrawer(id) {
                this.activeTicketId = id;
            },
            closeDrawer() {
                this.activeTicketId = null;
            }
        }"
        @keydown.escape.window="closeDrawer()"
        class="space-y-[20px]"
    >
        {{-- 1. Header (satu jenis huruf + tombol Ekspor di kanan) --}}
        <div class="flex flex-col gap-[12px] sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[26px] font-extrabold leading-[32px] tracking-[-0.6px] text-[#020617]">
                    Antrean Aspirasi
                </h1>
                <p class="mt-[4px] text-[14px] font-medium leading-[20px] text-[#475569]">
                    {{ __('admin.queue_subtitle', ['total' => $totalCount, 'sla' => $slaAttentionCount]) }}
                </p>
            </div>

            <a
                href="{{ route('admin.queue.export', $baseQuery) }}"
                class="inline-flex h-[42px] shrink-0 items-center justify-center gap-[8px] rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13.5px] font-bold text-[#0f172a] shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                <x-heroicon-o-arrow-down-tray class="size-[17px] text-[#475569]" />
                <span>Ekspor</span>
            </a>
        </div>

        {{-- Flash status --}}
        @if (session('status'))
            <div
                role="status"
                class="flex items-center gap-[10px] rounded-[14px] border border-[#a7f3d0] bg-[#ecfdf5] px-[16px] py-[12px] text-[13.5px] font-semibold text-[#065f46]"
            >
                <x-heroicon-o-check-circle class="size-[18px] shrink-0 text-[#059669]" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- 2. Kartu Ringkasan Sesuai Tahap SOP yang Bisa Diklik sebagai Filter --}}
        <div class="grid grid-cols-2 gap-[12px] lg:grid-cols-4">
            {{-- Lewat SLA (Merah hanya untuk yang gawat) --}}
            <a
                href="{{ $quickCardUrl('overdue') }}"
                class="flex flex-col justify-between rounded-[14px] border p-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $filters['quick'] === 'overdue' ? 'border-[#e11d48] bg-[#fff1f2] ring-1 ring-[#e11d48]' : ($summaryCards['overdue'] > 0 ? 'border-[#fecdd3] bg-[#fff1f2]/60 hover:border-[#fda4af]' : 'border-slate-200 bg-white hover:border-slate-300') }}"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <span class="text-[13px] font-bold {{ $summaryCards['overdue'] > 0 ? 'text-[#9f1239]' : 'text-[#475569]' }}">
                        Lewat SLA
                    </span>
                    <span class="size-[8px] rounded-full {{ $summaryCards['overdue'] > 0 ? 'bg-[#e11d48]' : 'bg-slate-300' }}"></span>
                </div>
                <p class="mt-[8px] tabular-nums text-[28px] font-extrabold leading-[32px] {{ $summaryCards['overdue'] > 0 ? 'text-[#881337]' : 'text-[#020617]' }}">
                    {{ $summaryCards['overdue'] }}
                </p>
            </a>

            {{-- Jatuh tempo ≤ 2 hari --}}
            <a
                href="{{ $quickCardUrl('due_soon') }}"
                class="flex flex-col justify-between rounded-[14px] border p-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $filters['quick'] === 'due_soon' ? 'border-[#f97316] bg-[#fff7ed] ring-1 ring-[#f97316]' : 'border-slate-200 bg-white hover:border-slate-300' }}"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <span class="text-[13px] font-bold text-[#475569]">Jatuh tempo ≤ 2 hari</span>
                    <span class="size-[8px] rounded-full {{ $summaryCards['due_soon'] > 0 ? 'bg-[#f97316]' : 'bg-slate-300' }}"></span>
                </div>
                <p class="mt-[8px] tabular-nums text-[28px] font-extrabold leading-[32px] text-[#020617]">
                    {{ $summaryCards['due_soon'] }}
                </p>
            </a>

            {{-- Menunggu cek ulang (PJ · SOP langkah 8) --}}
            <a
                href="{{ $quickCardUrl('review') }}"
                class="flex flex-col justify-between rounded-[14px] border p-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $filters['quick'] === 'review' ? 'border-[#0f172a] bg-slate-50 ring-1 ring-[#0f172a]' : 'border-slate-200 bg-white hover:border-slate-300' }}"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <span class="text-[13px] font-bold text-[#475569]">Menunggu cek ulang</span>
                    <span class="text-[11px] font-bold text-[#64748b]">Unit PJ</span>
                </div>
                <p class="mt-[8px] tabular-nums text-[28px] font-extrabold leading-[32px] text-[#020617]">
                    {{ $summaryCards['review'] }}
                </p>
            </a>

            {{-- Menunggu validasi (KS · SOP langkah 9) --}}
            <a
                href="{{ $quickCardUrl('validation') }}"
                class="flex flex-col justify-between rounded-[14px] border p-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $filters['quick'] === 'validation' ? 'border-[#0f766e] bg-[#f0fdfa] ring-1 ring-[#0f766e]' : 'border-slate-200 bg-white hover:border-slate-300' }}"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <span class="text-[13px] font-bold text-[#475569]">Menunggu validasi</span>
                    <span class="text-[11px] font-bold text-[#0f766e]">Kepsek</span>
                </div>
                <p class="mt-[8px] tabular-nums text-[28px] font-extrabold leading-[32px] text-[#020617]">
                    {{ $summaryCards['validation'] }}
                </p>
            </a>
        </div>

        {{-- 3. Card Utama: Tab, Filter 1 Baris, Bulk Action Bar, Tabel, & Paginasi --}}
        <div class="overflow-hidden rounded-[16px] border border-slate-200 bg-white shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
            {{-- Tab: Semua · Keluhan & Saran · Apresiasi --}}
            <div class="flex items-center gap-[6px] overflow-x-auto border-b border-slate-200/80 px-[16px] pt-[12px]">
                @foreach ($typeTabs as $typeKey => $tab)
                    @php
                        $active = $filters['type'] === $typeKey;
                        $tabParams = $baseQuery;
                        unset($tabParams['page']);
                        if ($typeKey === 'all') {
                            unset($tabParams['type']);
                        } else {
                            $tabParams['type'] = $typeKey;
                        }
                    @endphp
                    <a
                        href="{{ route('admin.queue.index', $tabParams) }}"
                        @if ($active) aria-current="page" @endif
                        class="inline-flex shrink-0 items-center gap-[8px] border-b-2 px-[14px] pb-[12px] pt-[4px] text-[14px] font-bold transition {{ $active ? 'border-[#f97316] text-[#020617]' : 'border-transparent text-[#475569] hover:text-[#020617]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-[6px] px-[7px] py-[1px] tabular-nums text-[12px] font-bold {{ $active ? 'bg-[#fff7ed] text-[#9a3412]' : 'bg-slate-100 text-[#475569]' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Satu Baris Filter (auto-apply saat dipilih; Reset muncul hanya jika ada filter aktif) --}}
            <form method="GET" action="{{ route('admin.queue.index') }}" class="border-b border-slate-200/80 bg-slate-50/40 p-[14px]">
                @if ($filters['type'] !== 'all')
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
                @if ($filters['quick'] !== '')
                    <input type="hidden" name="quick" value="{{ $filters['quick'] }}">
                @endif
                @if ($filters['sla'])
                    <input type="hidden" name="sla" value="attention">
                @endif
                @if ($filters['sort'] !== 'urgency')
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                @endif
                @if ($filters['dir'] !== 'asc')
                    <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
                @endif
                @if ($filters['per_page'] !== 15)
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                @endif

                <div class="flex flex-wrap items-center gap-[8px]">
                    <div class="relative min-w-[220px] flex-1">
                        <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-[12px] top-1/2 size-[16px] -translate-y-1/2 text-[#64748b]" />
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="{{ __('admin.queue_search_placeholder') }}"
                            aria-label="{{ __('admin.queue_search_placeholder') }}"
                            onchange="this.form.submit()"
                            class="h-[40px] w-full rounded-[10px] border border-slate-200 bg-white pl-[36px] pr-[12px] text-[13.5px] font-medium text-[#0f172a] placeholder:text-[#64748b] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                        />
                    </div>

                    <select
                        name="status"
                        aria-label="Filter Status"
                        onchange="this.form.submit()"
                        class="h-[40px] rounded-[10px] border border-slate-200 bg-white px-[10px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="all">Status: Semua</option>
                        @foreach ($statusOptions as $statusKey => $opt)
                            <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>
                                {{ $opt['label'] }} ({{ $opt['count'] }})
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="category"
                        aria-label="Filter Kategori"
                        onchange="this.form.submit()"
                        class="h-[40px] max-w-[210px] rounded-[10px] border border-slate-200 bg-white px-[10px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="">Kategori: Semua</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    @if (! $isApresiasiTab)
                        <select
                            name="priority"
                            aria-label="Filter Prioritas"
                            onchange="this.form.submit()"
                            class="h-[40px] rounded-[10px] border border-slate-200 bg-white px-[10px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                        >
                            <option value="">Prioritas: Semua</option>
                            @foreach (Priority::cases() as $priorityCase)
                                <option value="{{ $priorityCase->value }}" @selected($filters['priority'] === $priorityCase->value)>
                                    {{ __('admin.priority_'.$priorityCase->value) }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <select
                        name="period"
                        aria-label="Filter Periode"
                        onchange="this.form.submit()"
                        class="h-[40px] rounded-[10px] border border-slate-200 bg-white px-[10px] text-[13px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    >
                        <option value="">Periode: Semua</option>
                        @foreach ($periodOptions as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($filters['period'] === $pKey)>
                                {{ $pLabel }}
                            </option>
                        @endforeach
                    </select>

                    @if ($hasFilters)
                        <a
                            href="{{ route('admin.queue.index') }}"
                            class="inline-flex h-[40px] items-center justify-center rounded-[10px] border border-slate-300 bg-white px-[12px] text-[13px] font-bold text-[#334155] transition hover:bg-slate-100"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Bulk Action Bar (khusus PJ saat ada tiket dicentang) --}}
            @if ($isPj && ! $isApresiasiTab)
                <form
                    method="POST"
                    action="{{ route('admin.queue.bulk') }}"
                    x-show="selectedIds.length > 0"
                    x-cloak
                    class="flex flex-wrap items-center justify-between gap-[10px] border-b border-[#fed7aa] bg-[#fff7ed] px-[16px] py-[10px]"
                >
                    @csrf
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>

                    <div class="flex items-center gap-[10px]">
                        <span class="text-[13px] font-extrabold text-[#9a3412]" x-text="selectedIds.length + ' aspirasi dipilih'"></span>
                        <button
                            type="button"
                            @click="selectedIds = []"
                            class="text-[12.5px] font-bold text-[#475569] underline hover:text-[#0f172a]"
                        >
                            Batal
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-[8px]">
                        <select
                            name="action"
                            x-model="bulkAction"
                            aria-label="Pilih aksi massal"
                            class="h-[36px] rounded-[9px] border border-[#fdba74] bg-white px-[10px] text-[12.5px] font-bold text-[#0f172a]"
                        >
                            <option value="priority">Tetapkan prioritas (tiket Diterima)</option>
                            <option value="appreciate">Catat sebagai Apresiasi (Positif)</option>
                        </select>

                        <select
                            x-show="bulkAction === 'priority'"
                            name="priority"
                            aria-label="Pilih prioritas"
                            class="h-[36px] rounded-[9px] border border-[#fdba74] bg-white px-[10px] text-[12.5px] font-semibold text-[#0f172a]"
                        >
                            @foreach (Priority::cases() as $priorityCase)
                                <option value="{{ $priorityCase->value }}">{{ __('admin.priority_'.$priorityCase->value) }}</option>
                            @endforeach
                        </select>

                        <button
                            type="submit"
                            class="inline-flex h-[36px] items-center rounded-[9px] bg-[#f97316] px-[14px] text-[12.5px] font-extrabold text-[#0f172a] transition hover:bg-[#ea580c]"
                        >
                            Terapkan
                        </button>
                    </div>
                </form>
            @endif

            {{-- 4 & 5. Tabel (Header menempel saat digulir, kolom berbeda per tab) --}}
            @if ($aspirations->isEmpty())
                <div class="space-y-[12px] p-[40px] text-center">
                    <x-heroicon-o-inbox class="mx-auto size-[32px] text-[#94a3b8]" />
                    <p class="text-[14px] font-semibold text-[#475569]">{{ __('admin.queue_empty') }}</p>
                    @if ($hasFilters)
                        <a
                            href="{{ route('admin.queue.index') }}"
                            class="inline-flex h-[38px] items-center justify-center rounded-[10px] border border-slate-200 bg-white px-[14px] text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50"
                        >
                            Reset filter
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop Table with Sticky Header --}}
                <div class="hidden max-h-[68vh] overflow-auto md:block">
                    @if ($isApresiasiTab)
                        {{-- 5. Tabel Apresiasi --}}
                        <table class="w-full border-collapse text-left">
                            <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50/95 backdrop-blur-xs">
                                <tr class="text-[12.5px] font-bold text-[#475569]">
                                    <th class="px-[16px] py-[12px]">
                                        <a href="{{ $sortUrl('ticket') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Aspirasi</span>
                                        </a>
                                    </th>
                                    <th class="px-[12px] py-[12px]">Ditujukan kepada</th>
                                    <th class="px-[12px] py-[12px]">Pengirim</th>
                                    <th class="px-[12px] py-[12px]">
                                        <a href="{{ $sortUrl('date') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Tanggal</span>
                                            @if ($filters['sort'] === 'date')
                                                <span>{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-[16px] py-[12px]">
                                        <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Status</span>
                                        </a>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70">
                                @foreach ($aspirations as $row)
                                    @php
                                        /** @var \App\Models\Aspiration $aspiration */
                                        $aspiration = $row['aspiration'];
                                        $submitterRole = $roleLabels[$aspiration->user?->primaryRole()?->value ?? ''] ?? '';
                                    @endphp
                                    <tr
                                        @click="openDrawer({{ $aspiration->id }})"
                                        class="cursor-pointer transition hover:bg-[#fff7ed]/50"
                                    >
                                        <td class="max-w-[400px] px-[16px] py-[12px]">
                                            <p class="line-clamp-2 text-[14px] font-bold leading-[20px] text-[#020617]">
                                                {{ Str::limit($aspiration->memo, 110) }}
                                            </p>
                                            <p class="mt-[2px] font-mono text-[12.5px] font-semibold text-[#475569]">
                                                #{{ $aspiration->ticket_code }}
                                            </p>
                                        </td>
                                        <td class="px-[12px] py-[12px] text-[13.5px] font-semibold text-[#334155]">
                                            {{ $aspiration->category?->name ?? '—' }}
                                        </td>
                                        <td class="px-[12px] py-[12px] text-[13.5px] font-medium text-[#334155]">
                                            {{ $aspiration->user?->name ?? '—' }}
                                            @if ($submitterRole !== '')
                                                <span class="block text-[12px] text-[#475569]">{{ $submitterRole }}</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-[12px] py-[12px] text-[13px] font-medium text-[#475569]">
                                            {{ $aspiration->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }}
                                        </td>
                                        <td class="px-[16px] py-[12px]">
                                            @if ($aspiration->is_appreciation)
                                                <span class="inline-flex items-center rounded-[8px] border border-[#99f6e4] bg-[#f0fdfa] px-[10px] py-[3px] text-[12px] font-bold text-[#0f766e]">
                                                    Apresiasi dicatat
                                                </span>
                                            @else
                                                <x-status-badge :status="$aspiration->status" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        {{-- 4. Tabel Keluhan & Saran (dan Semua) --}}
                        <table class="w-full border-collapse text-left">
                            <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50/95 backdrop-blur-xs">
                                <tr class="text-[12.5px] font-bold text-[#475569]">
                                    @if ($isPj)
                                        <th class="w-[44px] py-[12px] pl-[16px] pr-[8px]">
                                            <input
                                                type="checkbox"
                                                :checked="allSelected()"
                                                @change="toggleAll()"
                                                aria-label="Pilih semua di halaman ini"
                                                class="size-[16px] cursor-pointer rounded border-slate-300 text-[#f97316] focus:ring-[#f97316]"
                                            />
                                        </th>
                                    @endif
                                    <th class="{{ $isPj ? 'px-[12px]' : 'pl-[16px] pr-[12px]' }} py-[12px]">
                                        <a href="{{ $sortUrl('ticket') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Aspirasi</span>
                                            @if ($filters['sort'] === 'ticket')
                                                <span>{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="whitespace-nowrap px-[12px] py-[12px]">
                                        <a href="{{ $sortUrl('date') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Tanggal masuk</span>
                                            @if ($filters['sort'] === 'date')
                                                <span class="text-[#c2410c]">{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-[12px] py-[12px]">
                                        <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Status</span>
                                            @if ($filters['sort'] === 'status')
                                                <span>{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-[12px] py-[12px]">
                                        <a href="{{ $sortUrl('priority') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Prioritas</span>
                                            @if ($filters['sort'] === 'priority')
                                                <span>{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-[16px] py-[12px]">
                                        <a href="{{ $sortUrl('urgency') }}" class="inline-flex items-center gap-[4px] hover:text-[#020617]">
                                            <span>Tenggat</span>
                                            @if ($filters['sort'] === 'urgency')
                                                <span class="text-[#c2410c]">{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70">
                                @foreach ($aspirations as $row)
                                    @php
                                        /** @var \App\Models\Aspiration $aspiration */
                                        $aspiration = $row['aspiration'];
                                        /** @var \App\Support\SlaStatus $sla */
                                        $sla = $row['sla'];
                                        $finalPriority = $aspiration->priority;
                                        $suggestedPriority = $aspiration->priority_suggested;
                                        $headline = Str::limit($aspiration->memo, 110);
                                    @endphp
                                    <tr
                                        @click="openDrawer({{ $aspiration->id }})"
                                        :class="activeTicketId === {{ $aspiration->id }} ? 'bg-[#fff7ed]/70' : 'hover:bg-slate-50/90'"
                                        class="cursor-pointer transition"
                                    >
                                        @if ($isPj)
                                            <td class="py-[12px] pl-[16px] pr-[8px] align-top" @click.stop>
                                                <input
                                                    type="checkbox"
                                                    value="{{ $aspiration->id }}"
                                                    x-model.number="selectedIds"
                                                    aria-label="Pilih tiket #{{ $aspiration->ticket_code }}"
                                                    class="mt-[3px] size-[16px] cursor-pointer rounded border-slate-300 text-[#f97316] focus:ring-[#f97316]"
                                                />
                                            </td>
                                        @endif

                                        {{-- Aspirasi (judul singkat maks 2 baris + kategori · #kode) --}}
                                        <td class="max-w-[420px] {{ $isPj ? 'px-[12px]' : 'pl-[16px] pr-[12px]' }} py-[12px] align-top">
                                            <p class="line-clamp-2 text-[14px] font-bold leading-[20px] text-[#020617]">
                                                {{ $headline }}
                                            </p>
                                            <p class="mt-[3px] flex flex-wrap items-center gap-[6px] text-[12.5px] font-medium text-[#475569]">
                                                <span>{{ $aspiration->category?->name ?? '—' }}</span>
                                                <span class="text-slate-300" aria-hidden="true">·</span>
                                                <span class="font-mono font-semibold text-[#334155]">#{{ $aspiration->ticket_code }}</span>
                                            </p>
                                        </td>

                                        {{-- Tanggal masuk --}}
                                        <td class="whitespace-nowrap px-[12px] py-[12px] align-top text-[13px] font-medium text-[#475569]">
                                            {{ $aspiration->created_at?->timezone(config('aspirasi.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d M Y') }}
                                            <span class="block text-[11.5px] text-[#64748b]">
                                                {{ $aspiration->created_at?->timezone(config('aspirasi.timezone', 'Asia/Jakarta'))->format('H.i') }} WIB
                                            </span>
                                        </td>

                                        {{-- Status --}}
                                        <td class="px-[12px] py-[12px] align-top">
                                            <x-status-badge :status="$aspiration->status" />
                                        </td>

                                        {{-- Prioritas (lebih kalem; merah hanya untuk SLA gawat) --}}
                                        <td class="px-[12px] py-[12px] align-top">
                                            @if ($finalPriority !== null)
                                                <span @class([
                                                    'inline-flex items-center whitespace-nowrap rounded-[8px] border px-[9px] py-[2px] text-[12px] font-bold leading-[18px]',
                                                    'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412]' => $finalPriority === Priority::Tinggi,
                                                    'border-slate-200 bg-slate-100 text-[#334155]' => $finalPriority === Priority::Sedang,
                                                    'border-slate-200 bg-white text-[#475569]' => $finalPriority === Priority::Rendah,
                                                ])>
                                                    {{ __('admin.priority_'.$finalPriority->value) }}
                                                </span>
                                            @elseif ($suggestedPriority !== null)
                                                <span class="inline-flex items-center whitespace-nowrap rounded-[8px] border border-[#fde68a] bg-[#fefce8] px-[9px] py-[2px] text-[12px] font-bold leading-[18px] text-[#854d0e]">
                                                    {{ __('admin.priority_suggested_prefix') }}: {{ __('admin.priority_'.$suggestedPriority->value) }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center whitespace-nowrap rounded-[8px] border border-slate-200 bg-slate-50 px-[9px] py-[2px] text-[12px] font-semibold leading-[18px] text-[#475569]">
                                                    {{ __('admin.priority_unset') }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Tenggat SLA --}}
                                        <td class="px-[16px] py-[12px] align-top">
                                            <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                {{-- Mobile Cards (seluruh kartu klik membuka panel detail) --}}
                <div class="divide-y divide-slate-200/80 md:hidden">
                    @foreach ($aspirations as $row)
                        @php
                            /** @var \App\Models\Aspiration $aspiration */
                            $aspiration = $row['aspiration'];
                            /** @var \App\Support\SlaStatus $sla */
                            $sla = $row['sla'];
                            $finalPriority = $aspiration->priority;
                            $suggestedPriority = $aspiration->priority_suggested;
                        @endphp
                        <article
                            @click="openDrawer({{ $aspiration->id }})"
                            class="cursor-pointer space-y-[8px] p-[16px] transition hover:bg-slate-50"
                        >
                            <div class="flex items-center justify-between gap-[8px]">
                                <span class="font-mono text-[12.5px] font-bold text-[#334155]">#{{ $aspiration->ticket_code }}</span>
                                <x-status-badge :status="$aspiration->status" />
                            </div>
                            <h3 class="line-clamp-2 text-[14.5px] font-bold leading-[20px] text-[#020617]">
                                {{ Str::limit($aspiration->memo, 100) }}
                            </h3>
                            <p class="text-[12.5px] font-medium text-[#475569]">
                                {{ $aspiration->category?->name }}
                                <span class="text-slate-300" aria-hidden="true">·</span>
                                <span>{{ $aspiration->created_at?->timezone(config('aspirasi.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d M Y, H.i') }} WIB</span>
                            </p>
                            <div class="flex flex-wrap items-center justify-between gap-[8px]">
                                <span class="text-[12.5px] font-bold text-[#334155]">
                                    @if ($finalPriority !== null)
                                        {{ __('admin.priority_'.$finalPriority->value) }}
                                    @elseif ($suggestedPriority !== null)
                                        {{ __('admin.priority_suggested_prefix') }}: {{ __('admin.priority_'.$suggestedPriority->value) }}
                                    @else
                                        {{ __('admin.priority_unset') }}
                                    @endif
                                </span>
                                <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- 6. Bawah Halaman: Pilihan jumlah data (15, 30, 50) + Paginasi terang berbahasa Indonesia --}}
                <div class="flex flex-col gap-[12px] border-t border-slate-200/80 bg-slate-50/40 px-[16px] py-[14px] sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-[12px]">
                        <form method="GET" action="{{ route('admin.queue.index') }}" class="flex items-center gap-[8px]">
                            @foreach ($baseQuery as $paramKey => $paramVal)
                                @if ($paramKey !== 'per_page')
                                    <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                                @endif
                            @endforeach
                            <label for="per-page-select" class="text-[13px] font-medium text-[#475569]">Tampilkan</label>
                            <select
                                id="per-page-select"
                                name="per_page"
                                onchange="this.form.submit()"
                                class="h-[34px] rounded-[8px] border border-slate-200 bg-white px-[10px] text-[13px] font-bold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                            >
                                @foreach ([15, 30, 50] as $size)
                                    <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                        </form>

                        <p class="text-[13px] font-medium text-[#475569]">
                            Menampilkan <strong class="font-bold text-[#020617]">{{ $aspirations->firstItem() }}–{{ $aspirations->lastItem() }}</strong>
                            dari <strong class="font-bold text-[#020617]">{{ $aspirations->total() }}</strong> aspirasi
                        </p>
                    </div>

                    <x-admin-pagination :paginator="$aspirations" />
                </div>
            @endif
        </div>

        {{-- Slide-Over Panel Detail Samping (klik baris tanpa kehilangan posisi daftar) --}}
        <div
            x-show="activeTicket !== null"
            x-cloak
            class="fixed inset-0 z-50 flex justify-end bg-slate-950/35 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-label="Pratinjau detail aspirasi"
            @click.self="closeDrawer()"
        >
            <div
                x-show="activeTicket !== null"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="flex h-full w-full max-w-[460px] flex-col border-l border-slate-200 bg-white shadow-2xl"
            >
                <template x-if="activeTicket">
                    <div class="flex h-full flex-col">
                        {{-- Drawer Header --}}
                        <div class="flex items-center justify-between gap-[12px] border-b border-slate-200 px-[20px] py-[16px]">
                            <div>
                                <p class="font-mono text-[13px] font-extrabold text-[#0f172a]" x-text="'#' + activeTicket.ticket_code"></p>
                                <p class="mt-[2px] text-[12.5px] font-medium text-[#475569]" x-text="activeTicket.created_at"></p>
                            </div>
                            <button
                                type="button"
                                @click="closeDrawer()"
                                aria-label="Tutup panel detail"
                                class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 text-[#334155] transition hover:bg-slate-50"
                            >
                                <x-heroicon-o-x-mark class="size-[18px]" />
                            </button>
                        </div>

                        {{-- Drawer Body --}}
                        <div class="flex-1 space-y-[18px] overflow-y-auto p-[20px]">
                            <div class="flex flex-wrap items-center gap-[8px]">
                                <span class="rounded-[8px] border border-slate-200 bg-slate-100 px-[10px] py-[3px] text-[12px] font-bold text-[#334155]" x-text="activeTicket.status_label"></span>
                                <span class="rounded-[8px] border border-slate-200 bg-white px-[10px] py-[3px] text-[12px] font-bold text-[#334155]" x-text="'Prioritas: ' + activeTicket.priority_label"></span>
                                <span
                                    class="rounded-[8px] border px-[10px] py-[3px] text-[12px] font-bold"
                                    :class="activeTicket.sla_state === 'overdue' || activeTicket.sla_state === 'late' ? 'border-[#fecdd3] bg-[#fff1f2] text-[#be123c]' : 'border-slate-200 bg-slate-50 text-[#334155]'"
                                    x-text="activeTicket.sla_label"
                                ></span>
                            </div>

                            {{-- Isi Aspirasi --}}
                            <div class="rounded-[14px] border border-[#fde047] bg-[#fef9c3]/80 p-[16px]">
                                <p class="text-[12px] font-bold text-[#854d0e]">Isi Aspirasi</p>
                                <p class="mt-[6px] whitespace-pre-line text-[14px] font-medium leading-[22px] text-[#0f172a]" x-text="activeTicket.memo"></p>
                            </div>

                            {{-- Metadata (Sentimen dipindah ke detail!) --}}
                            <dl class="divide-y divide-slate-200/70 rounded-[12px] border border-slate-200 bg-slate-50/50 px-[14px] text-[13px]">
                                <div class="flex items-center justify-between gap-[12px] py-[10px]">
                                    <dt class="font-medium text-[#475569]">Pengirim</dt>
                                    <dd class="text-right font-bold text-[#0f172a]" x-text="activeTicket.submitter"></dd>
                                </div>
                                <div class="flex items-center justify-between gap-[12px] py-[10px]">
                                    <dt class="font-medium text-[#475569]">Kategori</dt>
                                    <dd class="text-right font-bold text-[#0f172a]" x-text="activeTicket.category"></dd>
                                </div>
                                <div class="flex items-center justify-between gap-[12px] py-[10px]">
                                    <dt class="font-medium text-[#475569]">Lokasi</dt>
                                    <dd class="text-right font-semibold text-[#334155]" x-text="activeTicket.location"></dd>
                                </div>
                                <div class="flex items-center justify-between gap-[12px] py-[10px]">
                                    <dt class="font-medium text-[#475569]">Sentimen</dt>
                                    <dd class="text-right font-bold text-[#0f172a]" x-text="activeTicket.sentiment_label"></dd>
                                </div>
                            </dl>

                            {{-- Aksi Cepat: Catat sebagai Apresiasi (jika Positif & Pending & PJ) --}}
                            <template x-if="activeTicket.can_quick_appreciate">
                                <form method="POST" :action="activeTicket.appreciate_url" class="space-y-[8px] rounded-[12px] border border-[#99f6e4] bg-[#f0fdfa] p-[14px]">
                                    @csrf
                                    <p class="text-[12.5px] font-bold text-[#115e59]">Jalur cepat apresiasi</p>
                                    <textarea
                                        name="note"
                                        rows="2"
                                        required
                                        class="w-full rounded-[9px] border border-[#99f6e4] bg-white px-[10px] py-[8px] text-[13px] font-medium text-[#0f172a]"
                                    >{{ __('admin.appreciation_note_default') }}</textarea>
                                    <button
                                        type="submit"
                                        class="inline-flex h-[38px] w-full items-center justify-center rounded-[9px] bg-[#0f766e] px-[14px] text-[13px] font-bold text-white transition hover:bg-[#115e59]"
                                    >
                                        Catat sebagai Apresiasi
                                    </button>
                                </form>
                            </template>
                        </div>

                        {{-- Drawer Footer --}}
                        <div class="border-t border-slate-200 bg-slate-50/70 p-[16px]">
                            <a
                                :href="activeTicket.detail_url"
                                class="inline-flex h-[44px] w-full items-center justify-center gap-[8px] rounded-[12px] bg-[#f97316] px-[18px] text-[14px] font-extrabold text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c]"
                            >
                                <span>Buka halaman detail penuh</span>
                                <x-heroicon-o-arrow-right class="size-[16px]" />
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
</x-admin-layout>
