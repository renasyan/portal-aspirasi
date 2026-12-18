@php
    $user = auth()->user();
    $roleLabel = $user->primaryRole()?->label() ?? '';
    $currentRole = $roleKey ?? ($user->primaryRole()?->value ?? 'siswa');
    $identityLine = implode(' · ', array_filter([
        $roleLabel,
        $user->class_name,
        $user->username,
    ], fn (?string $v): bool => filled($v)));

    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $memoPlaceholder = __("portal.role_memo_placeholder.{$currentRole}");
    $locationPlaceholder = __("portal.role_location_placeholder.{$currentRole}");
    $isParent = $currentRole === 'ortu';

    $categoryMetaMap = [
        'Fasilitas dan Infrastruktur' => [
            'subtitle' => 'PC, AC, WiFi, proyektor, meja/kursi',
            'icon' => 'computer-desktop',
            'badgeClass' => 'bg-[#ffedd5] text-[#c2410c]',
            'keywords' => ['ac', 'wifi', 'internet', 'jaringan', 'proyektor', 'komputer', 'pc', 'laptop', 'kursi', 'meja', 'lampu', 'listrik', 'kipas', 'papan', 'lab', 'rusak', 'mati', 'panas'],
        ],
        'Akademik dan Pembelajaran' => [
            'subtitle' => 'Jadwal, modul praktik, materi KBM',
            'icon' => 'book-open',
            'badgeClass' => 'bg-[#eff6ff] text-[#2563eb]',
            'keywords' => ['jadwal', 'pelajaran', 'modul', 'praktik', 'ujian', 'nilai', 'tugas', 'guru', 'materi', 'kbm', 'belajar', 'ulangan', 'prakerin', 'pkl'],
        ],
        'Kesiswaan dan Kedisiplinan' => [
            'subtitle' => 'OSIS, ekskul, tata tertib siswa',
            'icon' => 'user-group',
            'badgeClass' => 'bg-[#eef2ff] text-[#4f46e5]',
            'keywords' => ['osis', 'ekskul', 'ekstrakurikuler', 'seragam', 'disiplin', 'telat', 'terlambat', 'tata tertib', 'aturan', 'perundungan', 'bully', 'upacara'],
        ],
        'Lingkungan dan Kebersihan' => [
            'subtitle' => 'Toilet, kebersihan kelas & koridor',
            'icon' => 'sparkles',
            'badgeClass' => 'bg-[#ecfdf5] text-[#059669]',
            'keywords' => ['toilet', 'wc', 'kamar mandi', 'sampah', 'kotor', 'bau', 'bersih', 'kebersihan', 'koridor', 'kantin', 'taman', 'air', 'keran', 'bocor'],
        ],
        'Keamanan dan Kenyamanan' => [
            'subtitle' => 'Area parkir, gerbang, penerangan',
            'icon' => 'shield-check',
            'badgeClass' => 'bg-[#f0f9ff] text-[#0284c7]',
            'keywords' => ['parkir', 'gerbang', 'satpam', 'keamanan', 'aman', 'motor', 'helm', 'hilang', 'gelap', 'penerangan', 'bising', 'jemput', 'pagar'],
        ],
        'Pelayanan dan Informasi Sekolah' => [
            'subtitle' => 'Surat pengantar, administrasi, TU',
            'icon' => 'building-office-2',
            'badgeClass' => 'bg-[#fefce8] text-[#b45309]',
            'keywords' => ['tu', 'tata usaha', 'surat', 'administrasi', 'informasi', 'pengumuman', 'pembayaran', 'spp', 'beasiswa', 'izin', 'kartu', 'rapor', 'ijazah'],
        ],
    ];

    $categoriesPayload = $categories->map(function ($category) use ($categoryMetaMap): array {
        $meta = $categoryMetaMap[$category->name] ?? [
            'subtitle' => 'Kategori aspirasi sekolah',
            'icon' => 'squares-2x2',
            'badgeClass' => 'bg-[#fff7ed] text-[#c2410c]',
            'keywords' => [],
        ];

        return [
            'id' => (string) $category->id,
            'name' => $category->name,
            'subtitle' => $meta['subtitle'],
            'icon' => $meta['icon'],
            'badgeClass' => $meta['badgeClass'],
            'keywords' => $meta['keywords'],
        ];
    })->values()->all();

    $validationMessages = [
        'memo_required' => __('portal.validation_memo_required'),
        'memo_min' => __('portal.validation_memo_min', ['min' => $minChars]),
        'memo_max' => __('portal.validation_memo_max', ['max' => $maxChars]),
        'category_required' => __('portal.validation_category_required'),
        'attachment_type' => __('portal.validation_attachment_type'),
        'attachment_size' => __('portal.validation_attachment_size'),
    ];
@endphp

<x-pengirim-layout :title="__('portal.form_title')" active-nav="create">
    <x-slot name="header">
        {{-- Mobile Header (< lg) --}}
        <div class="flex h-[56px] items-center justify-between gap-[10px] lg:hidden">
            <a
                href="{{ route('pengirim.home') }}"
                aria-label="{{ __('portal.form_back_home') }}"
                class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                <x-heroicon-o-arrow-left class="size-[20px]" />
            </a>

            <div class="min-w-0 flex-1 text-center">
                <h1 class="truncate text-[16px] font-extrabold leading-[20px] text-[#020617]">
                    {{ __('portal.form_title') }}
                </h1>
                <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#475569]">
                    {{ __('portal.school_name') }}
                </p>
            </div>

            <span
                aria-hidden="true"
                class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]"
            >
                <x-heroicon-o-pencil-square class="size-[20px]" />
            </span>
        </div>

        {{-- Desktop Breadcrumb & Title (lg+) --}}
        <div class="hidden lg:flex lg:items-center lg:justify-between lg:gap-4">
            <div class="space-y-1.5">
                <a
                    href="{{ route('pengirim.home') }}"
                    class="inline-flex items-center gap-1.5 rounded-[8px] text-[13px] font-semibold text-[#475569] transition hover:text-[#020617] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-arrow-left class="size-[16px]" />
                    <span>{{ __('portal.form_back_home') }}</span>
                </a>
                <h1 class="text-[24px] font-extrabold leading-[30px] tracking-[-0.6px] text-[#020617]">
                    {{ __('portal.form_title') }}
                </h1>
            </div>
        </div>
    </x-slot>

    <form
        method="POST"
        action="{{ route('pengirim.aspirations.store') }}"
        enctype="multipart/form-data"
        novalidate
        x-data="{
            draftKey: @js('portal_aspirasi_draft_'.$user->id),
            categories: @js($categoriesPayload),
            activeTickets: @js($activeAspirations ?? []),
            messages: @js($validationMessages),
            templateText: @js(__('portal.form_memo_template_text')),
            minChars: {{ (int) $minChars }},
            maxChars: {{ (int) $maxChars }},
            maxBytes: {{ (int) config('aspirasi.upload.max_kb', 3072) * 1024 }},
            memo: @js((string) old('memo', '')),
            selectedCategoryId: @js((string) old('category_id', '')),
            location: @js((string) old('location', '')),
            fileName: '',
            fileSizeLabel: '',
            hasDraft: false,
            privacyExpanded: false,
            submitted: false,
            touched: { memo: false, category: false },
            clientErrors: { memo: '', category: '', attachment: '' },
            serverErrors: {
                memo: @js($errors->first('memo') ?? ''),
                category: @js($errors->first('category_id') ?? ''),
                attachment: @js($errors->first('attachment') ?? ''),
            },
            init() {
                if (this.memo === '' && this.selectedCategoryId === '' && this.location === '') {
                    try {
                        const raw = localStorage.getItem(this.draftKey);
                        if (raw) {
                            const draft = JSON.parse(raw);
                            if (draft && (draft.memo || draft.category_id || draft.location)) {
                                this.memo = typeof draft.memo === 'string' ? draft.memo : '';
                                this.location = typeof draft.location === 'string' ? draft.location : '';
                                const validCat = this.categories.some((c) => c.id === String(draft.category_id ?? ''));
                                this.selectedCategoryId = validCat ? String(draft.category_id) : '';
                                this.hasDraft = true;
                            }
                        }
                    } catch (e) {}
                }
            },
            saveDraft() {
                try {
                    if (this.memo.trim() === '' && this.selectedCategoryId === '' && this.location.trim() === '') {
                        localStorage.removeItem(this.draftKey);
                        this.hasDraft = false;
                        return;
                    }
                    localStorage.setItem(this.draftKey, JSON.stringify({
                        memo: this.memo,
                        category_id: this.selectedCategoryId,
                        location: this.location,
                    }));
                    this.hasDraft = true;
                } catch (e) {}
            },
            clearDraft() {
                this.memo = '';
                this.selectedCategoryId = '';
                this.location = '';
                this.hasDraft = false;
                this.touched = { memo: false, category: false };
                this.clientErrors = { memo: '', category: '', attachment: '' };
                try {
                    localStorage.removeItem(this.draftKey);
                } catch (e) {}
            },
            get memoError() {
                return this.clientErrors.memo || this.serverErrors.memo;
            },
            get categoryError() {
                return this.clientErrors.category || this.serverErrors.category;
            },
            get attachmentError() {
                return this.clientErrors.attachment || this.serverErrors.attachment;
            },
            get remainingMinChars() {
                const len = this.memo.trim().length;
                return len > 0 && len < this.minChars ? (this.minChars - len) : 0;
            },
            get showMaxCounter() {
                return this.memo.length >= Math.floor(this.maxChars * 0.8);
            },
            get suggestedCategory() {
                if (this.selectedCategoryId !== '') return null;
                const text = this.memo.toLowerCase();
                if (text.trim().length < 6) return null;
                let best = null;
                let bestScore = 0;
                for (const cat of this.categories) {
                    let score = 0;
                    for (const kw of (cat.keywords || [])) {
                        if (text.includes(kw)) score++;
                    }
                    if (score > bestScore) {
                        bestScore = score;
                        best = cat;
                    }
                }
                return bestScore > 0 ? best : null;
            },
            get similarTicket() {
                const text = this.memo.toLowerCase().trim();
                if (text.length < 10 || this.activeTickets.length === 0) return null;
                const stopWords = new Set(['yang', 'untuk', 'dengan', 'tidak', 'sudah', 'sangat', 'tapi', 'bikin', 'terganggu', 'sekolah', 'mohon', 'tolong', 'karena', 'agar', 'dari', 'pada', 'atau', 'bisa', 'akan']);
                const words = text
                    .replace(/[^a-z0-9\s]/g, ' ')
                    .split(/\s+/)
                    .filter((w) => w.length >= 4 && !stopWords.has(w));
                if (words.length < 2) return null;
                const uniqueWords = [...new Set(words)];
                for (const ticket of this.activeTickets) {
                    const hay = ticket.memo.toLowerCase();
                    let matches = 0;
                    for (const w of uniqueWords) {
                        if (hay.includes(w)) matches++;
                    }
                    if (matches >= 2) {
                        return ticket;
                    }
                }
                return null;
            },
            validateMemo(forceRequired = false) {
                const len = this.memo.trim().length;
                if (len === 0) {
                    this.clientErrors.memo = forceRequired ? this.messages.memo_required : '';
                } else if (len < this.minChars) {
                    this.clientErrors.memo = this.messages.memo_min;
                } else if (this.memo.length > this.maxChars) {
                    this.clientErrors.memo = this.messages.memo_max;
                } else {
                    this.clientErrors.memo = '';
                }
            },
            validateCategory() {
                this.clientErrors.category = this.selectedCategoryId ? '' : this.messages.category_required;
            },
            onMemoInput() {
                this.serverErrors.memo = '';
                this.saveDraft();
                if (this.touched.memo || this.submitted) {
                    this.validateMemo(this.submitted);
                }
            },
            onMemoBlur() {
                if (this.memo.trim().length > 0 || this.submitted) {
                    this.touched.memo = true;
                    this.validateMemo(this.submitted);
                }
            },
            insertTemplate() {
                if (this.memo.trim() === '') {
                    this.memo = this.templateText;
                } else if (!this.memo.includes(this.templateText)) {
                    this.memo = this.templateText + '\n' + this.memo;
                }
                this.saveDraft();
                this.$nextTick(() => this.$refs.memoInput?.focus());
            },
            selectCategory(id) {
                this.selectedCategoryId = id;
                this.touched.category = true;
                this.serverErrors.category = '';
                this.validateCategory();
                this.saveDraft();
            },
            handleFileChange(event) {
                this.serverErrors.attachment = '';
                const file = event.target.files[0];
                if (!file) {
                    this.fileName = '';
                    this.fileSizeLabel = '';
                    this.clientErrors.attachment = '';
                    return;
                }
                const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
                const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
                const allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
                if (!allowedTypes.includes(file.type) && !allowedExts.includes(ext)) {
                    this.clientErrors.attachment = this.messages.attachment_type;
                    this.fileName = '';
                    this.fileSizeLabel = '';
                    event.target.value = '';
                    return;
                }
                if (file.size > this.maxBytes) {
                    this.clientErrors.attachment = this.messages.attachment_size;
                    this.fileName = '';
                    this.fileSizeLabel = '';
                    event.target.value = '';
                    return;
                }
                this.clientErrors.attachment = '';
                this.fileName = file.name;
                const kb = file.size / 1024;
                this.fileSizeLabel = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB';
            },
            clearFile() {
                this.fileName = '';
                this.fileSizeLabel = '';
                this.clientErrors.attachment = '';
                this.serverErrors.attachment = '';
                if (this.$refs.attachmentInput) {
                    this.$refs.attachmentInput.value = '';
                }
            },
            handleSubmit(event) {
                this.submitted = true;
                this.touched.memo = true;
                this.touched.category = true;
                this.validateMemo(true);
                this.validateCategory();
                if (this.clientErrors.memo || this.clientErrors.category || this.clientErrors.attachment) {
                    event.preventDefault();
                    if (this.clientErrors.memo) {
                        this.$refs.memoInput?.focus();
                    } else if (this.clientErrors.category) {
                        this.$refs.categorySection?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            }
        }"
        x-on:submit="handleSubmit($event)"
        class="space-y-[18px] pt-[6px] lg:grid lg:grid-cols-12 lg:items-start lg:gap-8 lg:space-y-0 lg:pt-0"
    >
        @csrf
        <input type="hidden" name="category_id" :value="selectedCategoryId" />

        {{-- Kolom Kanan (Desktop) / Ringkas di Atas (Mobile): Identitas + Privasi 1 Baris --}}
        <aside class="space-y-[12px] lg:order-2 lg:col-span-4 lg:sticky lg:top-24 lg:space-y-5">
            {{-- Identitas Pengirim Otomatis --}}
            <section
                aria-label="Identitas pengirim"
                class="flex items-center gap-[12px] rounded-[16px] border border-slate-200/90 bg-white p-[14px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5"
            >
                <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[12px] font-extrabold text-[#9a3412]">
                    {{ $initials }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="hidden text-[11px] font-semibold uppercase tracking-wide text-[#475569] lg:block">
                        Identitas akun terdaftar
                    </p>
                    <p class="truncate text-[14px] font-bold leading-[18px] text-[#020617] lg:mt-0.5">
                        {{ $user->name }}
                    </p>
                    <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#475569]">
                        {{ $identityLine }}
                    </p>
                </div>
            </section>

            {{-- Mobile: Privasi Ringkas 1 Baris + Selengkapnya --}}
            <section
                aria-label="{{ __('portal.form_privacy_title') }}"
                class="rounded-[14px] border border-[#99f6e4] bg-[#f0fdfa] px-[14px] py-[10px] lg:hidden"
            >
                <div class="flex items-center justify-between gap-[8px]">
                    <p class="flex min-w-0 items-center gap-[6px] text-[12px] font-semibold leading-[17px] text-[#115e59]">
                        <x-heroicon-o-shield-check class="size-[16px] shrink-0 text-[#0d9488]" />
                        <span class="truncate">{{ __('portal.form_privacy_compact') }}</span>
                    </p>
                    <button
                        type="button"
                        x-on:click="privacyExpanded = !privacyExpanded"
                        :aria-expanded="privacyExpanded.toString()"
                        class="inline-flex min-h-[36px] shrink-0 items-center rounded-[8px] px-[6px] text-[12px] font-bold text-[#0f766e] underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0f766e]/50"
                        x-text="privacyExpanded ? @js(__('portal.form_privacy_less')) : @js(__('portal.form_privacy_more'))"
                    >
                        {{ __('portal.form_privacy_more') }}
                    </button>
                </div>

                <ul x-show="privacyExpanded" x-cloak class="mt-[10px] space-y-[8px] border-t border-[#99f6e4]/70 pt-[10px] text-[12px] font-medium leading-[18px] text-[#134e4a]">
                    <li class="flex items-start gap-[8px]">
                        <x-heroicon-o-clock class="mt-[2px] size-[14px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_1') }}</span>
                    </li>
                    <li class="flex items-start gap-[8px]">
                        <x-heroicon-o-lock-closed class="mt-[2px] size-[14px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_2') }}</span>
                    </li>
                    <li class="flex items-start gap-[8px]">
                        <x-heroicon-o-eye-slash class="mt-[2px] size-[14px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_3') }}</span>
                    </li>
                </ul>
            </section>

            {{-- Desktop: Panduan Privasi & Target Respon (3 Kalimat Pendek) --}}
            <section
                aria-label="{{ __('portal.form_privacy_title') }}"
                class="hidden rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-5 lg:block"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-[10px] border border-[#99f6e4] bg-white text-[#0f766e]">
                        <x-heroicon-o-shield-check class="size-[18px]" />
                    </span>
                    <h2 class="text-[14px] font-extrabold leading-[18px] text-[#115e59]">
                        {{ __('portal.form_privacy_title') }}
                    </h2>
                </div>

                <ul class="mt-3.5 space-y-2.5 text-[12.5px] font-medium leading-[19px] text-[#134e4a]">
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-clock class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_1') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-lock-closed class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_2') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-eye-slash class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>{{ __('portal.form_privacy_point_3') }}</span>
                    </li>
                </ul>
            </section>
        </aside>

        {{-- Kolom Kiri (Desktop) / Utama (Mobile): Formulir Aspirasi --}}
        <div class="space-y-[20px] lg:order-1 lg:col-span-8 lg:space-y-6 lg:rounded-[20px] lg:border lg:border-slate-200/80 lg:bg-white lg:p-6 lg:shadow-[0_4px_16px_rgba(15,23,42,0.04)]">
            {{-- 1. Catatan Aspirasi (Sticky Note Canvas + Readable Sans Input) --}}
            <div class="pt-[8px]">
                <div class="relative">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 rotate-1 rounded-[18px] border border-[#99f6e4]/60 bg-[#ccfbf1]"></div>
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -rotate-1 rounded-[18px] border border-[#fed7aa]/60 bg-[#ffedd5]"></div>

                    {{-- 3D Push Pin --}}
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -top-[12px] left-1/2 z-20 flex -translate-x-1/2 flex-col items-center drop-shadow-[0_3px_5px_rgba(15,23,42,0.28)]"
                    >
                        <span class="flex size-[20px] items-center justify-center rounded-full border-2 border-[#334155] bg-[#0f172a]">
                            <span class="size-[5px] rounded-full bg-[#94a3b8]"></span>
                        </span>
                        <span class="-mt-[2px] h-[9px] w-[2px] bg-[#334155]"></span>
                    </div>

                    <div
                        class="relative z-10 rounded-[18px] border bg-[#fef9c3] px-[18px] pb-[16px] pt-[24px] shadow-[0_10px_24px_rgba(180,83,9,0.12)] transition lg:px-5"
                        :class="memoError
                            ? 'border-[#dc2626] ring-2 ring-[#dc2626]/20'
                            : 'border-[#fde047] focus-within:border-[#f97316] focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-[8px]">
                            <label
                                for="memo"
                                class="text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-[#78350f]"
                            >
                                {{ __('portal.form_memo_sticky_label') }}
                                <span class="ml-[2px] text-[13px] font-extrabold text-[#dc2626]" aria-hidden="true">*</span>
                            </label>

                            <div class="flex items-center gap-[8px]">
                                <span
                                    x-show="remainingMinChars > 0"
                                    x-cloak
                                    class="rounded-[8px] bg-[#fde68a] px-[8px] py-[2px] text-[11px] font-bold text-[#92400e]"
                                    x-text="'Kurang ' + remainingMinChars + ' karakter lagi'"
                                ></span>
                                <span
                                    x-show="showMaxCounter"
                                    x-cloak
                                    class="font-mono text-[11.5px] font-bold"
                                    :class="memo.length >= maxChars ? 'text-[#dc2626]' : 'text-[#92400e]'"
                                    x-text="memo.length + ' / ' + maxChars"
                                ></span>
                            </div>
                        </div>

                        <textarea
                            x-ref="memoInput"
                            id="memo"
                            name="memo"
                            rows="5"
                            x-model="memo"
                            x-on:input="onMemoInput()"
                            x-on:blur="onMemoBlur()"
                            maxlength="{{ $maxChars }}"
                            @if ($focusMemo) autofocus @endif
                            :aria-invalid="memoError ? 'true' : 'false'"
                            aria-describedby="memo-hint memo-error"
                            required
                            placeholder="{{ $memoPlaceholder }}"
                            class="mt-[12px] block w-full resize-none border-0 bg-transparent p-0 font-display text-[22px] font-bold leading-[30px] text-[#0f172a] placeholder:font-display placeholder:text-[22px] placeholder:font-bold placeholder:text-[#64748b]/85 focus:outline-none focus:ring-0"
                        >{{ old('memo') }}</textarea>

                        {{-- Toolbar bawah sticky note: Template opsional + Status draf --}}
                        <div class="mt-[10px] flex flex-wrap items-center justify-between gap-[8px] border-t border-[#fcd34d]/60 pt-[10px]">
                            <button
                                type="button"
                                x-on:click="insertTemplate()"
                                class="inline-flex min-h-[36px] items-center gap-[5px] rounded-[10px] border border-[#fcd34d] bg-[#fef08a]/70 px-[10px] text-[12px] font-bold text-[#78350f] transition hover:bg-[#fde047]/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                            >
                                <x-heroicon-o-sparkles class="size-[14px]" />
                                <span>{{ __('portal.form_memo_template_insert') }}</span>
                            </button>

                            <div class="flex items-center gap-[8px] text-[11.5px] font-semibold text-[#78350f]/80">
                                <span id="memo-hint" x-show="!hasDraft">
                                    {{ __('portal.form_memo_free_hint') }}
                                </span>
                                <template x-if="hasDraft">
                                    <span class="inline-flex items-center gap-[8px]">
                                        <span class="text-[#047857]">{{ __('portal.form_draft_saved') }}</span>
                                        <button
                                            type="button"
                                            x-on:click="clearDraft()"
                                            class="font-bold text-[#9a3412] underline underline-offset-2 hover:text-[#7c2d12]"
                                        >
                                            {{ __('portal.form_draft_clear') }}
                                        </button>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Deteksi Potensi Duplikat (Client-side Hint) --}}
                <div
                    x-show="similarTicket !== null"
                    x-cloak
                    role="status"
                    class="mt-[10px] rounded-[14px] border border-[#fed7aa] bg-[#fff7ed] p-[12px] text-[12.5px] text-[#7c2d12]"
                >
                    <div class="flex items-start gap-[8px]">
                        <x-heroicon-o-information-circle class="mt-[1px] size-[18px] shrink-0 text-[#ea580c]" />
                        <div class="min-w-0 flex-1">
                            <p class="font-bold">{{ __('portal.form_duplicate_title') }}</p>
                            <p class="mt-[2px] text-[12px] text-[#9a3412]">{{ __('portal.form_duplicate_desc') }}</p>
                            <template x-if="similarTicket">
                                <a
                                    :href="similarTicket.url"
                                    class="mt-[6px] inline-flex items-center gap-[6px] rounded-[8px] border border-[#fed7aa] bg-white px-[10px] py-[6px] text-[12px] font-bold text-[#9a3412] transition hover:bg-[#ffedd5]"
                                >
                                    <span class="whitespace-nowrap font-mono" x-text="'#' + similarTicket.ticket_code"></span>
                                    <span class="truncate max-w-[200px]" x-text="similarTicket.memo"></span>
                                    <x-heroicon-o-arrow-right class="size-[13px] shrink-0" />
                                </a>
                            </template>
                        </div>
                    </div>
                </div>

                <p
                    id="memo-error"
                    x-show="memoError !== ''"
                    x-cloak
                    role="alert"
                    class="mt-[8px] flex items-start gap-[6px] text-[12.5px] font-semibold leading-[17px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[15px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="memoError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('memo')" class="mt-[8px]" />
                </noscript>
            </div>

            {{-- 2. Kartu Pilihan Kategori Aspirasi (Selalu Terlihat, Role-Filtered 6/4/2 + Saran Otomatis) --}}
            <div x-ref="categorySection">
                <div class="flex flex-wrap items-center justify-between gap-[8px]">
                    <span
                        id="category-label"
                        class="block text-[13.5px] font-bold leading-[20px] text-[#020617]"
                    >
                        {{ __('portal.form_category_label') }}
                        <span class="ml-[2px] text-[14px] font-extrabold text-[#dc2626]" aria-hidden="true">*</span>
                    </span>

                    {{-- Saran Kategori Otomatis --}}
                    <div
                        x-show="suggestedCategory !== null"
                        x-cloak
                        class="flex items-center gap-[6px] rounded-full border border-[#fed7aa] bg-[#fff7ed] py-[3px] pl-[10px] pr-[4px] text-[11.5px] font-semibold text-[#9a3412]"
                    >
                        <span>{{ __('portal.form_category_suggested') }}</span>
                        <strong x-text="suggestedCategory ? suggestedCategory.name : ''"></strong>
                        <button
                            type="button"
                            x-on:click="suggestedCategory && selectCategory(suggestedCategory.id)"
                            class="rounded-full bg-[#f97316] px-[8px] py-[2px] text-[11px] font-bold text-[#0f172a] transition hover:bg-[#ea580c]"
                        >
                            {{ __('portal.form_category_apply_suggestion') }}
                        </button>
                    </div>
                </div>

                <div
                    role="radiogroup"
                    aria-labelledby="category-label"
                    aria-describedby="category-error"
                    class="mt-[10px] grid grid-cols-1 gap-[8px] sm:grid-cols-2"
                >
                    @foreach ($categories as $category)
                        @php
                            $meta = $categoryMetaMap[$category->name] ?? [
                                'subtitle' => 'Kategori aspirasi sekolah',
                                'icon' => 'squares-2x2',
                                'badgeClass' => 'bg-[#fff7ed] text-[#c2410c]',
                            ];
                            $catId = (string) $category->id;
                        @endphp
                        <button
                            type="button"
                            role="radio"
                            :aria-checked="(selectedCategoryId === '{{ $catId }}').toString()"
                            x-on:click="selectCategory('{{ $catId }}')"
                            class="flex min-h-[56px] w-full items-center justify-between gap-[10px] rounded-[14px] border px-[12px] py-[10px] text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]"
                            :class="selectedCategoryId === '{{ $catId }}'
                                ? 'border-[#f97316] bg-[#fff7ed] ring-2 ring-[#f97316]/20'
                                : (categoryError ? 'border-[#fca5a5] bg-white hover:border-[#f97316]/60' : 'border-slate-200/90 bg-white hover:border-slate-300 hover:bg-slate-50/70')"
                        >
                            <div class="flex min-w-0 items-center gap-[10px]">
                                <span class="flex size-[38px] shrink-0 items-center justify-center rounded-[11px] {{ $meta['badgeClass'] }}">
                                    @switch($meta['icon'])
                                        @case('computer-desktop')
                                            <x-heroicon-o-computer-desktop class="size-[19px]" />
                                            @break
                                        @case('book-open')
                                            <x-heroicon-o-book-open class="size-[19px]" />
                                            @break
                                        @case('user-group')
                                            <x-heroicon-o-user-group class="size-[19px]" />
                                            @break
                                        @case('sparkles')
                                            <x-heroicon-o-sparkles class="size-[19px]" />
                                            @break
                                        @case('shield-check')
                                            <x-heroicon-o-shield-check class="size-[19px]" />
                                            @break
                                        @case('building-office-2')
                                            <x-heroicon-o-building-office-2 class="size-[19px]" />
                                            @break
                                        @default
                                            <x-heroicon-o-squares-2x2 class="size-[19px]" />
                                    @endswitch
                                </span>

                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold leading-[17px] text-[#020617]">
                                        {{ $category->name }}
                                    </p>
                                    <p class="mt-[2px] line-clamp-1 text-[11.5px] font-medium leading-[15px] text-[#475569]">
                                        {{ $meta['subtitle'] }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="flex size-[22px] shrink-0 items-center justify-center rounded-full border transition"
                                :class="selectedCategoryId === '{{ $catId }}'
                                    ? 'border-[#f97316] bg-[#f97316] text-white'
                                    : 'border-slate-300 bg-white text-transparent'"
                                aria-hidden="true"
                            >
                                <x-heroicon-o-check class="size-[13px] stroke-[2.8]" />
                            </span>
                        </button>
                    @endforeach
                </div>

                <p
                    id="category-error"
                    x-show="categoryError !== ''"
                    x-cloak
                    role="alert"
                    class="mt-[8px] flex items-start gap-[6px] text-[12.5px] font-semibold leading-[17px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[15px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="categoryError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-[8px]" />
                </noscript>
            </div>

            {{-- 3. Lokasi Kejadian (Opsional) --}}
            <div>
                <label
                    for="location"
                    class="block text-[13.5px] font-bold leading-[20px] text-[#020617]"
                >
                    {{ __('portal.form_location_label') }}
                    <span class="ml-[4px] text-[12px] font-medium text-[#475569]">{{ __('portal.form_optional_badge') }}</span>
                </label>

                <div class="relative mt-[8px]">
                    <x-heroicon-o-map-pin class="pointer-events-none absolute left-[14px] top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" />
                    <input
                        id="location"
                        name="location"
                        type="text"
                        maxlength="150"
                        x-model="location"
                        x-on:input="saveDraft()"
                        value="{{ old('location') }}"
                        placeholder="{{ $locationPlaceholder }}"
                        class="h-[48px] w-full rounded-[14px] border border-slate-200/90 bg-white pl-[42px] pr-[14px] text-[13.5px] font-medium text-[#0f172a] placeholder:text-[#64748b] shadow-[0_2px_5px_rgba(15,23,42,0.03)] transition focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    />
                </div>
                <x-input-error :messages="$errors->get('location')" class="mt-[6px]" />
            </div>

            {{-- 4. Foto / Dokumen Bukti (Opsional, <= 3 MB) --}}
            <div>
                <div class="mb-[8px]">
                    <span class="text-[13.5px] font-bold leading-[20px] text-[#020617]">
                        {{ __('portal.form_attachment_label') }}
                    </span>
                    <span class="ml-[4px] text-[12px] font-medium text-[#475569]">{{ __('portal.form_optional_badge') }}</span>
                </div>

                <div
                    class="flex items-center justify-between gap-[10px] rounded-[16px] border bg-white px-[14px] py-[12px] shadow-[0_2px_6px_rgba(15,23,42,0.04)] transition"
                    :class="attachmentError ? 'border-[#dc2626] bg-[#fff1f2]/30 ring-2 ring-[#dc2626]/15' : 'border-slate-200/90'"
                >
                    <div class="flex min-w-0 items-center gap-[12px]">
                        <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa]/80 bg-[#fff7ed] text-[#ea580c]">
                            <x-heroicon-o-photo class="size-[20px]" />
                        </span>
                        <div class="min-w-0">
                            <p
                                class="truncate text-[13.5px] font-bold leading-[18px] text-[#020617]"
                                x-text="fileName || @js(__('portal.form_attachment_title'))"
                            >
                                {{ __('portal.form_attachment_title') }}
                            </p>
                            <p
                                class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#475569]"
                                x-text="fileSizeLabel || @js(__('portal.form_attachment_hint'))"
                            >
                                {{ __('portal.form_attachment_hint') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-[6px]">
                        <button
                            type="button"
                            x-show="fileName !== ''"
                            x-cloak
                            x-on:click="clearFile()"
                            aria-label="{{ __('portal.form_attachment_remove') }}"
                            title="{{ __('portal.form_attachment_remove') }}"
                            class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#475569] transition hover:border-rose-200 hover:bg-rose-50 hover:text-[#be123c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-x-mark class="size-[18px]" />
                        </button>

                        <label
                            for="attachment"
                            class="inline-flex h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] px-[14px] text-[13px] font-bold text-[#c2410c] transition hover:bg-[#ffedd5] focus-within:ring-2 focus-within:ring-[#f97316]"
                            x-text="fileName ? @js(__('portal.form_attachment_change')) : @js(__('portal.form_attachment_pick'))"
                        >
                            {{ __('portal.form_attachment_pick') }}
                        </label>
                    </div>

                    <input
                        x-ref="attachmentInput"
                        id="attachment"
                        name="attachment"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                        x-on:change="handleFileChange($event)"
                        class="sr-only"
                    />
                </div>

                <p
                    id="attachment-error"
                    x-show="attachmentError !== ''"
                    x-cloak
                    role="alert"
                    class="mt-[6px] flex items-start gap-[6px] text-[12.5px] font-semibold leading-[17px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[15px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="attachmentError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('attachment')" class="mt-[6px]" />
                </noscript>
            </div>

            {{-- Primary Submit CTA (Sticky Bottom Bar on Mobile, Inline Right on Desktop) --}}
            <div class="fixed bottom-0 left-1/2 z-30 w-full max-w-[390px] -translate-x-1/2 border-t border-slate-200/90 bg-white/95 px-[20px] py-[12px] shadow-[0_-4px_20px_rgba(15,23,42,0.06)] backdrop-blur-md lg:static lg:z-auto lg:flex lg:max-w-none lg:translate-x-0 lg:justify-end lg:border-0 lg:bg-transparent lg:p-0 lg:pt-2 lg:shadow-none lg:backdrop-blur-none">
                <button
                    type="submit"
                    class="flex h-[52px] w-full items-center justify-center gap-[8px] rounded-[14px] bg-[#f97316] px-[20px] text-[15px] font-extrabold text-[#0f172a] shadow-[0_10px_22px_-6px_rgba(249,115,22,0.5)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2 lg:w-auto lg:min-w-[220px] lg:px-7"
                >
                    <x-heroicon-o-paper-airplane class="size-[18px]" />
                    <span>{{ __('portal.form_submit') }}</span>
                </button>
            </div>
        </div>
    </form>
</x-pengirim-layout>
