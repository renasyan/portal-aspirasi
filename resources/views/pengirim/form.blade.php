@php
    $user = auth()->user();
    $roleLabel = $user->primaryRole()?->label() ?? '';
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

    $categoryMetaMap = [
        'Fasilitas dan Infrastruktur' => [
            'subtitle' => 'PC, AC, Jaringan Internet, Proyektor Kelas',
            'icon' => 'computer-desktop',
            'badgeClass' => 'bg-[#ffedd5] text-[#c2410c]',
        ],
        'Akademik dan Pembelajaran' => [
            'subtitle' => 'Jadwal Pembelajaran, Modul Praktik, Guru',
            'icon' => 'book-open',
            'badgeClass' => 'bg-[#eff6ff] text-[#2563eb]',
        ],
        'Kesiswaan dan Kedisiplinan' => [
            'subtitle' => 'OSIS, Ekstrakurikuler, Tata Tertib Siswa',
            'icon' => 'user-group',
            'badgeClass' => 'bg-[#eef2ff] text-[#4f46e5]',
        ],
        'Lingkungan dan Kebersihan' => [
            'subtitle' => 'Toilet Siswa, Kebersihan Kelas & Koridor',
            'icon' => 'sparkles',
            'badgeClass' => 'bg-[#ecfdf5] text-[#059669]',
        ],
        'Keamanan dan Kenyamanan' => [
            'subtitle' => 'Area Parkir, Gerbang, Penerangan Sekolah',
            'icon' => 'shield-check',
            'badgeClass' => 'bg-[#f0f9ff] text-[#0284c7]',
        ],
        'Pelayanan dan Informasi Sekolah' => [
            'subtitle' => 'Surat Pengantar, Administrasi, Layanan TU',
            'icon' => 'building-office-2',
            'badgeClass' => 'bg-[#fefce8] text-[#b45309]',
        ],
    ];

    $categoriesPayload = $categories->map(function ($category) use ($categoryMetaMap): array {
        $meta = $categoryMetaMap[$category->name] ?? [
            'subtitle' => 'Kategori aspirasi sekolah',
            'icon' => 'squares-2x2',
            'badgeClass' => 'bg-[#fff7ed] text-[#c2410c]',
        ];

        return [
            'id' => (string) $category->id,
            'name' => $category->name,
            'subtitle' => $meta['subtitle'],
            'icon' => $meta['icon'],
            'badgeClass' => $meta['badgeClass'],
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
                <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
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
            categories: @js($categoriesPayload),
            messages: @js($validationMessages),
            minChars: {{ (int) $minChars }},
            maxChars: {{ (int) $maxChars }},
            maxBytes: {{ (int) config('aspirasi.upload.max_kb', 3072) * 1024 }},
            memo: @js((string) old('memo', '')),
            selectedCategoryId: @js((string) old('category_id', '')),
            categoryOpen: false,
            fileName: '',
            fileSizeLabel: '',
            touched: { memo: false, category: false },
            clientErrors: { memo: '', category: '', attachment: '' },
            serverErrors: {
                memo: @js($errors->first('memo') ?? ''),
                category: @js($errors->first('category_id') ?? ''),
                attachment: @js($errors->first('attachment') ?? ''),
            },
            get selectedCategory() {
                return this.categories.find((cat) => cat.id === this.selectedCategoryId) ?? null;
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
            validateMemo() {
                const len = this.memo.trim().length;
                if (len === 0) {
                    this.clientErrors.memo = this.messages.memo_required;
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
                if (this.touched.memo) {
                    this.validateMemo();
                }
            },
            selectCategory(id) {
                this.selectedCategoryId = id;
                this.categoryOpen = false;
                this.touched.category = true;
                this.serverErrors.category = '';
                this.validateCategory();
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
                this.touched.memo = true;
                this.touched.category = true;
                this.validateMemo();
                this.validateCategory();
                if (this.clientErrors.memo || this.clientErrors.category || this.clientErrors.attachment) {
                    event.preventDefault();
                    if (this.clientErrors.memo) {
                        this.$refs.memoInput?.focus();
                    } else if (this.clientErrors.category) {
                        this.categoryOpen = true;
                        this.$refs.categoryTrigger?.focus();
                    }
                }
            }
        }"
        x-on:submit="handleSubmit($event)"
        class="space-y-[20px] pt-[6px] lg:grid lg:grid-cols-12 lg:items-start lg:gap-8 lg:space-y-0 lg:pt-0"
    >
        @csrf
        <input type="hidden" name="category_id" :value="selectedCategoryId" />

        {{-- Kolom Kanan (Desktop) / Atas (Mobile): Identitas Pengirim Otomatis + Panduan SLA --}}
        <aside class="space-y-[18px] lg:order-2 lg:col-span-4 lg:sticky lg:top-24">
            <section
                aria-label="Identitas pengirim"
                class="flex items-center gap-[12px] rounded-[16px] border border-slate-200/90 bg-white p-[14px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5"
            >
                <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[12px] font-extrabold text-[#9a3412]">
                    {{ $initials }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="hidden text-[11px] font-semibold uppercase tracking-wide text-[#64748b] lg:block">
                        Identitas pengirim otomatis
                    </p>
                    <p class="truncate text-[14px] font-bold leading-[18px] text-[#020617] lg:mt-0.5">
                        {{ $user->name }}
                    </p>
                    <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                        {{ $identityLine }}
                    </p>
                </div>
            </section>

            {{-- Panduan Privasi & Target Respon SLA (Desktop Only) --}}
            <section
                aria-label="Panduan privasi dan target respon SLA"
                class="hidden rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-5 lg:block"
            >
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-[10px] border border-[#99f6e4] bg-white text-[#0f766e]">
                        <x-heroicon-o-shield-check class="size-[18px]" />
                    </span>
                    <h2 class="text-[14px] font-extrabold leading-[18px] text-[#115e59]">
                        Privasi &amp; Target Respon SLA
                    </h2>
                </div>

                <ul class="mt-3.5 space-y-2.5 text-[12.5px] font-medium leading-[19px] text-[#134e4a]">
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-clock class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>Respon awal diproses maksimal <strong>3×24 jam kerja</strong> oleh Unit Penanggung Jawab dan Kepala Sekolah.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-lock-closed class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>Identitas pengirim dan bukti lampiran hanya dapat diakses oleh petugas sekolah yang berwenang.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-heroicon-o-document-check class="mt-0.5 size-[15px] shrink-0 text-[#0d9488]" />
                        <span>Sertakan detail kejadian, lokasi ruangan, atau foto bukti agar penanganan lebih cepat.</span>
                    </li>
                </ul>
            </section>
        </aside>

        {{-- Kolom Kiri (Desktop) / Utama (Mobile): Formulir Aspirasi --}}
        <div class="space-y-[20px] lg:order-1 lg:col-span-8 lg:space-y-6 lg:rounded-[20px] lg:border lg:border-slate-200/80 lg:bg-white lg:p-6 lg:shadow-[0_4px_16px_rgba(15,23,42,0.04)]">
            {{-- 1. Catatan Kendala (Direct Sticky Note Canvas — No White Textarea Box) --}}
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
                        class="relative z-10 rounded-[18px] border bg-[#fef9c3] px-[20px] pb-[18px] pt-[24px] shadow-[0_10px_24px_rgba(180,83,9,0.12)] transition"
                        :class="memoError
                            ? 'border-[#dc2626] ring-2 ring-[#dc2626]/20'
                            : 'border-[#fde047] focus-within:border-[#f97316] focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                    >
                        <div class="flex items-center justify-between gap-[8px]">
                            <label
                                for="memo"
                                class="text-[11px] font-extrabold uppercase tracking-[0.08em] text-[#92400e]/85"
                            >
                                {{ __('portal.form_memo_sticky_label') }}
                            </label>
                            <span
                                class="font-mono text-[11.5px] font-bold"
                                :class="memoError
                                    ? 'text-[#dc2626]'
                                    : (memo.trim().length > 0 && memo.trim().length < minChars ? 'text-[#c2410c]' : 'text-[#78350f]/80')"
                                x-text="memo.length + ' / ' + maxChars"
                            >
                                0 / {{ $maxChars }}
                            </span>
                        </div>

                        <textarea
                            x-ref="memoInput"
                            id="memo"
                            name="memo"
                            rows="6"
                            x-model="memo"
                            x-on:input="onMemoInput()"
                            x-on:blur="touched.memo = true; validateMemo()"
                            maxlength="{{ $maxChars }}"
                            @if ($focusMemo) autofocus @endif
                            :aria-invalid="memoError ? 'true' : 'false'"
                            aria-describedby="memo-error"
                            required
                            placeholder="{{ __('portal.form_memo_placeholder') }}"
                            class="mt-[12px] block w-full resize-none border-0 bg-transparent p-0 font-display text-[22px] font-bold leading-[30px] text-[#0f172a] placeholder:font-display placeholder:text-[22px] placeholder:font-bold placeholder:text-[#64748b]/85 focus:outline-none focus:ring-0"
                        >{{ old('memo') }}</textarea>
                    </div>
                </div>

                <p
                    id="memo-error"
                    x-show="memoError !== ''"
                    x-cloak
                    role="alert"
                    class="mt-[8px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="memoError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('memo')" class="mt-[8px]" />
                </noscript>
            </div>

            {{-- 2. Custom Dropdown Kategori Kendala (Role-Filtered 6/4/2) --}}
            <div x-on:click.outside="categoryOpen = false" x-on:keydown.escape.window="categoryOpen = false">
                <label
                    id="category-label"
                    for="category-trigger"
                    class="block text-[13px] font-bold leading-[20px] text-[#020617]"
                >
                    {{ __('portal.form_category_label') }}
                    <span class="text-[#f97316]" aria-hidden="true">*</span>
                </label>

                <div class="relative mt-[8px]">
                    <button
                        x-ref="categoryTrigger"
                        id="category-trigger"
                        type="button"
                        x-on:click="categoryOpen = !categoryOpen"
                        aria-haspopup="listbox"
                        aria-labelledby="category-label category-trigger"
                        :aria-expanded="categoryOpen.toString()"
                        :aria-invalid="categoryError ? 'true' : 'false'"
                        aria-describedby="category-error"
                        class="flex w-full items-center justify-between gap-[12px] rounded-[16px] border bg-white px-[14px] py-[12px] text-left shadow-[0_2px_6px_rgba(15,23,42,0.04)] transition focus:outline-none"
                        :class="categoryError
                            ? 'border-[#dc2626] bg-[#fff1f2]/30 ring-2 ring-[#dc2626]/15'
                            : (categoryOpen ? 'border-[#f97316] ring-2 ring-[#f97316]/15' : 'border-slate-200/90 hover:border-slate-300')"
                    >
                        <div class="flex min-w-0 items-center gap-[12px]">
                            {{-- Trigger Icon Badge --}}
                            <span
                                class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] transition"
                                :class="selectedCategory ? selectedCategory.badgeClass : 'border border-[#fed7aa] bg-[#fff7ed] text-[#ea580c]'"
                            >
                                <template x-if="!selectedCategory">
                                    <x-heroicon-o-squares-2x2 class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'computer-desktop'">
                                    <x-heroicon-o-computer-desktop class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'book-open'">
                                    <x-heroicon-o-book-open class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'user-group'">
                                    <x-heroicon-o-user-group class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'sparkles'">
                                    <x-heroicon-o-sparkles class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'shield-check'">
                                    <x-heroicon-o-shield-check class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'building-office-2'">
                                    <x-heroicon-o-building-office-2 class="size-[20px]" />
                                </template>
                                <template x-if="selectedCategory && selectedCategory.icon === 'squares-2x2'">
                                    <x-heroicon-o-squares-2x2 class="size-[20px]" />
                                </template>
                            </span>

                            <div class="min-w-0">
                                <p
                                    class="truncate text-[14px] font-bold leading-[19px]"
                                    :class="selectedCategory ? 'text-[#020617]' : 'text-[#334155]'"
                                    x-text="selectedCategory ? selectedCategory.name : @js(__('portal.form_category_placeholder'))"
                                >
                                    {{ __('portal.form_category_placeholder') }}
                                </p>
                                <p
                                    x-show="selectedCategory"
                                    x-cloak
                                    class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]"
                                    x-text="selectedCategory ? selectedCategory.subtitle : ''"
                                ></p>
                            </div>
                        </div>

                        <x-heroicon-o-chevron-down
                            class="size-[18px] shrink-0 transition-transform duration-150"
                            x-bind:class="categoryOpen ? 'rotate-180 text-[#ea580c]' : 'text-[#64748b]'"
                            aria-hidden="true"
                        />
                    </button>

                    {{-- Custom Dropdown List --}}
                    <ul
                        x-show="categoryOpen"
                        x-cloak
                        x-transition.opacity.duration.120ms
                        role="listbox"
                        aria-labelledby="category-label"
                        class="mt-[8px] space-y-[6px] rounded-[16px] border border-slate-200/90 bg-white p-[8px] shadow-[0_12px_28px_rgba(15,23,42,0.10)]"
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
                            <li role="option" :aria-selected="(selectedCategoryId === '{{ $catId }}').toString()">
                                <button
                                    type="button"
                                    x-on:click="selectCategory('{{ $catId }}')"
                                    class="flex w-full items-center justify-between gap-[12px] rounded-[12px] border px-[12px] py-[11px] text-left transition"
                                    :class="selectedCategoryId === '{{ $catId }}'
                                        ? 'border-[#fed7aa] bg-[#fff7ed]'
                                        : 'border-transparent hover:bg-slate-50'"
                                >
                                    <div class="flex min-w-0 items-center gap-[12px]">
                                        <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] {{ $meta['badgeClass'] }}">
                                            @switch($meta['icon'])
                                                @case('computer-desktop')
                                                    <x-heroicon-o-computer-desktop class="size-[20px]" />
                                                    @break
                                                @case('book-open')
                                                    <x-heroicon-o-book-open class="size-[20px]" />
                                                    @break
                                                @case('user-group')
                                                    <x-heroicon-o-user-group class="size-[20px]" />
                                                    @break
                                                @case('sparkles')
                                                    <x-heroicon-o-sparkles class="size-[20px]" />
                                                    @break
                                                @case('shield-check')
                                                    <x-heroicon-o-shield-check class="size-[20px]" />
                                                    @break
                                                @case('building-office-2')
                                                    <x-heroicon-o-building-office-2 class="size-[20px]" />
                                                    @break
                                                @default
                                                    <x-heroicon-o-squares-2x2 class="size-[20px]" />
                                            @endswitch
                                        </span>

                                        <div class="min-w-0">
                                            <p class="truncate text-[14px] font-bold leading-[19px] text-[#020617]">
                                                {{ $category->name }}
                                            </p>
                                            <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                                                {{ $meta['subtitle'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <span
                                        x-show="selectedCategoryId === '{{ $catId }}'"
                                        x-cloak
                                        class="flex size-[24px] shrink-0 items-center justify-center rounded-full bg-[#f97316] text-white"
                                        aria-hidden="true"
                                    >
                                        <x-heroicon-o-check class="size-[14px] stroke-[2.8]" />
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p
                    id="category-error"
                    x-show="categoryError !== ''"
                    x-cloak
                    role="alert"
                    class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="categoryError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-[6px]" />
                </noscript>
            </div>

            {{-- 3. Foto Bukti Fisik (Opsional, <= 3 MB) --}}
            <div>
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
                                class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]"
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
                            class="inline-flex size-[40px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#64748b] transition hover:border-rose-200 hover:bg-rose-50 hover:text-[#be123c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-x-mark class="size-[18px]" />
                        </button>

                        <label
                            for="attachment"
                            class="inline-flex h-[40px] shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] px-[16px] text-[13px] font-bold text-[#c2410c] transition hover:bg-[#ffedd5]"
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
                    class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                >
                    <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                    <span x-text="attachmentError"></span>
                </p>
                <noscript>
                    <x-input-error :messages="$errors->get('attachment')" class="mt-[6px]" />
                </noscript>
            </div>

            {{-- Primary Submit CTA --}}
            <div class="pt-[4px] lg:flex lg:justify-end">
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
