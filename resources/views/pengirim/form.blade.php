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
            memo: @js(old('memo', '')),
            fileName: '',
            fileSizeLabel: '',
            handleFileChange(event) {
                const file = event.target.files[0];
                if (!file) {
                    this.fileName = '';
                    this.fileSizeLabel = '';
                    return;
                }
                this.fileName = file.name;
                const kb = file.size / 1024;
                this.fileSizeLabel = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB';
            }
        }"
        class="space-y-[18px] pt-[6px] lg:grid lg:grid-cols-12 lg:items-start lg:gap-8 lg:space-y-0 lg:pt-0"
    >
        @csrf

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
                        <span>Sertakan lokasi ruangan atau foto bukti agar penanganan lebih cepat dan tepat sasaran.</span>
                    </li>
                </ul>
            </section>
        </aside>

        {{-- Kolom Kiri (Desktop) / Utama (Mobile): Formulir Aspirasi --}}
        <div class="space-y-[18px] lg:order-1 lg:col-span-8 lg:space-y-5 lg:rounded-[20px] lg:border lg:border-slate-200/80 lg:bg-white lg:p-6 lg:shadow-[0_4px_16px_rgba(15,23,42,0.04)]">
            {{-- Catatan Keluhan (Sunny Yellow Memo + 3D Pin) --}}
            <div>
                <div class="flex items-center justify-between gap-[8px]">
                    <label for="memo" class="text-[13px] font-bold leading-[20px] text-[#020617]">
                        {{ __('portal.form_memo_label') }}
                    </label>
                    <span
                        class="font-mono text-[11px] font-semibold"
                        :class="memo.length > 0 && memo.length < {{ $minChars }} ? 'text-[#c2410c]' : 'text-[#64748b]'"
                        x-text="memo.length + ' / {{ $maxChars }}'"
                    >
                        0 / {{ $maxChars }}
                    </span>
                </div>

                <div class="relative mt-[10px]">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 rotate-1 rounded-[16px] border border-[#99f6e4]/60 bg-[#ccfbf1]"></div>
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -rotate-1 rounded-[16px] border border-[#fed7aa]/60 bg-[#ffedd5]"></div>

                    {{-- Push pin --}}
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -top-[10px] left-1/2 z-20 flex -translate-x-1/2 flex-col items-center drop-shadow-[0_2px_4px_rgba(15,23,42,0.24)]"
                    >
                        <span class="flex size-[16px] items-center justify-center rounded-full border-2 border-[#334155] bg-[#0f172a]">
                            <span class="size-[4px] rounded-full bg-[#94a3b8]"></span>
                        </span>
                        <span class="-mt-[2px] h-[8px] w-[2px] bg-[#334155]"></span>
                    </div>

                    <div class="relative z-10 rounded-[16px] border border-[#fde047] bg-[#fef9c3] p-[16px] pt-[20px] shadow-[0_10px_24px_rgba(180,83,9,0.12)]">
                        <p class="font-display text-[19px] font-bold leading-[24px] text-[#9a3412]">
                            Mau ..., tapi ... bikin terganggu.
                        </p>
                        <textarea
                            id="memo"
                            name="memo"
                            rows="5"
                            x-model="memo"
                            maxlength="{{ $maxChars }}"
                            @if ($focusMemo) autofocus @endif
                            required
                            placeholder="{{ __('portal.form_memo_placeholder') }}"
                            class="mt-[8px] w-full resize-none rounded-[12px] border border-[#fcd34d]/80 bg-white/85 px-[14px] py-[12px] text-[14px] font-medium leading-[21px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/25"
                        >{{ old('memo') }}</textarea>
                        <p class="mt-[6px] text-[11px] font-medium text-[#451a03]/75">
                            {{ __('portal.form_memo_hint', ['min' => $minChars]) }}
                        </p>
                    </div>
                </div>

                <x-input-error :messages="$errors->get('memo')" class="mt-[6px]" />
            </div>

            {{-- Kategori & Lokasi --}}
            <div class="space-y-[18px] lg:grid lg:grid-cols-2 lg:gap-4 lg:space-y-0">
                {{-- Jenis Kategori Kendala (Role-Filtered 6/4/2) --}}
                <div>
                    <label for="category_id" class="block text-[13px] font-bold leading-[20px] text-[#020617]">
                        {{ __('portal.form_category_label') }}
                    </label>
                    <div class="relative mt-[6px]">
                        <span class="pointer-events-none absolute left-[12px] top-1/2 flex size-[36px] -translate-y-1/2 items-center justify-center rounded-[10px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]">
                            <x-heroicon-o-tag class="size-[16px]" />
                        </span>
                        <select
                            id="category_id"
                            name="category_id"
                            class="h-[56px] w-full rounded-[14px] border border-slate-200/90 bg-white pl-[58px] pr-[36px] text-[13.5px] font-semibold text-[#0f172a] shadow-[0_2px_5px_rgba(15,23,42,0.03)] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                        >
                            <option value="">{{ __('portal.form_category_placeholder') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-[6px]" />
                </div>

                {{-- Lokasi (Opsional) --}}
                <div>
                    <label for="location" class="block text-[13px] font-bold leading-[20px] text-[#020617]">
                        {{ __('portal.form_location_label') }}
                    </label>
                    <div class="relative mt-[6px]">
                        <x-heroicon-o-map-pin class="pointer-events-none absolute left-[14px] top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" />
                        <input
                            id="location"
                            name="location"
                            type="text"
                            value="{{ old('location') }}"
                            maxlength="150"
                            placeholder="{{ __('portal.form_location_placeholder') }}"
                            class="h-[48px] w-full rounded-[14px] border border-slate-200/90 bg-white pl-[42px] pr-[14px] text-[13.5px] font-medium text-[#0f172a] placeholder:text-[#64748b] shadow-[0_2px_5px_rgba(15,23,42,0.03)] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20 lg:h-[56px]"
                        />
                    </div>
                    <x-input-error :messages="$errors->get('location')" class="mt-[6px]" />
                </div>
            </div>

            {{-- Bukti Fisik (Opsional, <= 3 MB) --}}
            <div>
                <label for="attachment" class="block text-[13px] font-bold leading-[20px] text-[#020617]">
                    {{ __('portal.form_attachment_label') }}
                </label>

                <div class="mt-[6px] flex items-center justify-between gap-[10px] rounded-[14px] border border-slate-200/90 bg-white p-[12px] shadow-[0_2px_5px_rgba(15,23,42,0.03)]">
                    <div class="flex min-w-0 items-center gap-[12px]">
                        <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[10px] border border-slate-200/80 bg-[#f8fafc] text-[#475569]">
                            <x-heroicon-o-paper-clip class="size-[20px]" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-bold leading-[18px] text-[#020617]" x-text="fileName || @js(__('portal.form_attachment_title'))">
                                {{ __('portal.form_attachment_title') }}
                            </p>
                            <p class="truncate text-[11.5px] font-medium leading-[16px] text-[#64748b]" x-text="fileSizeLabel || @js(__('portal.form_attachment_hint'))">
                                {{ __('portal.form_attachment_hint') }}
                            </p>
                        </div>
                    </div>

                    <label
                        for="attachment"
                        class="inline-flex h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-slate-200/90 bg-[#f8fafc] px-[14px] text-[12px] font-bold text-[#0f172a] transition hover:bg-slate-100"
                    >
                        {{ __('portal.form_attachment_pick') }}
                    </label>
                    <input
                        id="attachment"
                        name="attachment"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                        @change="handleFileChange($event)"
                        class="sr-only"
                    />
                </div>

                <x-input-error :messages="$errors->get('attachment')" class="mt-[6px]" />
            </div>

            {{-- Primary Submit CTA --}}
            <div class="pt-[6px] lg:flex lg:justify-end">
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
