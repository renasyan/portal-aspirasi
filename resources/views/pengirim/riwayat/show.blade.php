@php
    use App\Enums\AspirationStatus;
    use Carbon\CarbonImmutable;

    $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
    $formatDateTime = fn ($dt): string => $dt !== null
        ? CarbonImmutable::parse($dt)->setTimezone($timezone)->locale('id')->translatedFormat('d M Y, H.i')
        : '';
    $formatShort = fn ($dt): string => $dt !== null
        ? CarbonImmutable::parse($dt)->setTimezone($timezone)->locale('id')->translatedFormat('d M, H.i')
        : __('portal.detail_step_waiting');

    $status = $aspiration->status;
    $isRejected = $status === AspirationStatus::Rejected;
    $isResolved = $status === AspirationStatus::Resolved;
    $isProcessing = in_array($status, [AspirationStatus::Approved, AspirationStatus::InProgress], true);

    $step2Done = $isResolved || $isRejected;
    $step2Active = $isProcessing;
    $step3Done = $isResolved || $isRejected;

    $step2Time = $isRejected
        ? ($aspiration->forwarded_at ?? $aspiration->decided_at)
        : ($aspiration->logs->firstWhere('to_status', AspirationStatus::InProgress)?->created_at
            ?? $aspiration->logs->firstWhere('to_status', AspirationStatus::Approved)?->created_at
            ?? $aspiration->decided_at);

    $step3Time = $isResolved
        ? ($aspiration->resolved_at ?? $aspiration->logs->last()?->created_at)
        : ($isRejected ? $aspiration->decided_at : null);

    $resolutionNote = $aspiration->logs
        ->reverse()
        ->firstWhere('to_status', AspirationStatus::Resolved)?->note
        ?? __('portal.ticket_summary.resolved');

    $latestProgressLog = $aspiration->logs->last();
    $logsDesc = $aspiration->logs->reverse()->values();
@endphp

<x-pengirim-layout :title="__('portal.detail_page_title').' #'.$aspiration->ticket_code" active-nav="history">
    <x-slot name="header">
        {{-- Mobile Header (< lg) --}}
        <div class="flex h-[56px] items-center justify-between gap-[10px] lg:hidden">
            <a
                href="{{ route('pengirim.history.index') }}"
                aria-label="{{ __('portal.detail_back_history') }}"
                class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                <x-heroicon-o-arrow-left class="size-[20px]" />
            </a>

            <div class="min-w-0 flex-1 text-center">
                <h1 class="truncate text-[16px] font-extrabold leading-[20px] text-[#020617]">
                    {{ __('portal.detail_page_title') }}
                </h1>
                <p class="truncate pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                    {{ __('portal.school_name') }}
                </p>
            </div>

            <span
                aria-hidden="true"
                class="inline-flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#475569]"
            >
                <x-heroicon-o-ticket class="size-[20px]" />
            </span>
        </div>

        {{-- Desktop Breadcrumb & Title (lg+) --}}
        <div class="hidden lg:flex lg:items-center lg:justify-between lg:gap-4">
            <div class="space-y-1.5">
                <a
                    href="{{ route('pengirim.history.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-[8px] text-[13px] font-semibold text-[#475569] transition hover:text-[#020617] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-arrow-left class="size-[16px]" />
                    <span>{{ __('portal.detail_back_history') }}</span>
                </a>
                <h1 class="text-[24px] font-extrabold leading-[30px] tracking-[-0.6px] text-[#020617]">
                    {{ __('portal.detail_page_title') }} <span class="font-mono text-[#c2410c]">#{{ $aspiration->ticket_code }}</span>
                </h1>
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            copied: false,
            expandedMemo: false,
            lightboxOpen: false,
            lightboxSrc: '',
            lightboxTitle: '',
            copyTicket(code) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(code);
                }
                this.copied = true;
                setTimeout(() => this.copied = false, 1800);
            },
            openLightbox(src, title) {
                this.lightboxSrc = src;
                this.lightboxTitle = title;
                this.lightboxOpen = true;
            }
        }"
        class="space-y-[16px] pt-[6px] lg:pt-0"
    >
        @if (session('aspiration_submitted_ticket'))
            <section
                role="status"
                aria-label="{{ __('portal.submitted_confirm_title') }}"
                x-init="try { localStorage.removeItem('portal_aspirasi_draft_{{ auth()->id() }}'); } catch (e) {}"
                class="rounded-[16px] border border-[#a7f3d0] bg-[#ecfdf5] p-[16px] shadow-[0_2px_8px_rgba(5,150,105,0.08)] lg:p-5"
            >
                <div class="flex items-start gap-[12px]">
                    <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] bg-[#10b981] text-white">
                        <x-heroicon-o-check class="size-[22px] stroke-[2.5]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[15px] font-extrabold text-[#065f46]">
                            {{ __('portal.submitted_confirm_title') }}
                        </h2>
                        <p class="mt-[4px] text-[12.5px] font-medium leading-[19px] text-[#047857]">
                            {{ __('portal.submitted_confirm_sla') }}
                        </p>
                        <div class="mt-[12px] flex flex-wrap items-center gap-[8px]">
                            <a
                                href="{{ route('pengirim.home') }}"
                                class="inline-flex h-[40px] items-center gap-[6px] rounded-[10px] border border-[#6ee7b7] bg-white px-[14px] text-[12.5px] font-bold text-[#065f46] transition hover:bg-[#f0fdf4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10b981]"
                            >
                                <x-heroicon-o-home class="size-[16px]" />
                                <span>{{ __('portal.submitted_confirm_home') }}</span>
                            </a>
                            <a
                                href="{{ route('pengirim.aspirations.create', ['focus' => 'memo']) }}"
                                class="inline-flex h-[40px] items-center gap-[6px] rounded-[10px] bg-[#065f46] px-[14px] text-[12.5px] font-bold text-white transition hover:bg-[#047857] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10b981]"
                            >
                                <x-heroicon-o-plus class="size-[16px]" />
                                <span>{{ __('portal.submitted_confirm_new') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @elseif (session('status'))
            <div
                role="status"
                class="flex items-start gap-[10px] rounded-[14px] border border-[#a7f3d0] bg-[#ecfdf5] px-[14px] py-[12px] text-[12.5px] font-semibold text-[#065f46]"
            >
                <x-heroicon-o-check-circle class="mt-[1px] size-[18px] shrink-0 text-[#059669]" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <div class="space-y-[16px] lg:grid lg:grid-cols-12 lg:items-start lg:gap-8 lg:space-y-0">
            {{-- Kolom Kiri (Desktop: lg:col-span-7): Ringkasan tiket, isi keluhan, lampiran, bukti penyelesaian --}}
            <div class="space-y-[16px] lg:col-span-7">
                {{-- Ticket Code + Status + Mobile 3-Step Progress Stepper --}}
                <section class="rounded-[16px] border border-slate-200/90 bg-white p-[16px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5">
                    <div class="flex items-start justify-between gap-[10px]">
                        <div class="flex min-w-0 items-center gap-[12px]">
                            <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]">
                                <x-heroicon-o-document-check class="size-[20px]" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-[6px]">
                                    <span class="font-mono text-[15px] font-extrabold text-[#020617]">
                                        #{{ $aspiration->ticket_code }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="copyTicket(@js($aspiration->ticket_code))"
                                        aria-label="{{ __('portal.detail_copy_ticket') }}"
                                        class="inline-flex size-[28px] items-center justify-center rounded-[8px] border border-slate-200/80 text-[#64748b] transition hover:bg-slate-50 hover:text-[#0f172a]"
                                    >
                                        <x-heroicon-o-clipboard-document class="size-[15px]" />
                                    </button>
                                    <span x-show="copied" x-cloak class="text-[11px] font-bold text-[#047857]">
                                        {{ __('portal.detail_copied') }}
                                    </span>
                                </div>
                                <p class="mt-[2px] text-[12px] font-medium text-[#64748b]">
                                    {{ $formatDateTime($aspiration->created_at) }} WIB
                                </p>
                            </div>
                        </div>

                        <x-status-badge :status="$status" class="shrink-0" />
                    </div>

                    {{-- 3-Step Horizontal Stepper (Mobile Only; desktop uses vertical stepper in right column) --}}
                    <div class="mt-[18px] lg:hidden">
                        <div class="relative flex items-center justify-between px-[6px]">
                            <div class="absolute left-[18px] right-[18px] top-1/2 flex h-[3px] -translate-y-1/2">
                                <div class="h-full flex-1 {{ $step2Active || $step2Done ? ($isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]') : 'bg-slate-200' }}"></div>
                                <div class="h-full flex-1 {{ $step3Done ? ($isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]') : 'bg-slate-200' }}"></div>
                            </div>

                            {{-- Step 1: Diterima --}}
                            <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full bg-[#10b981] text-white">
                                <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                            </span>

                            {{-- Step 2: Diproses / Diperiksa --}}
                            @if ($step2Done)
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full {{ $isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]' }} text-white">
                                    <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                                </span>
                            @elseif ($step2Active)
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full border-2 border-[#f97316] bg-[#fff7ed]">
                                    <span class="size-[8px] rounded-full bg-[#f97316]"></span>
                                </span>
                            @else
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>
                            @endif

                            {{-- Step 3: Selesai / Ditolak --}}
                            @if ($isResolved)
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full bg-[#10b981] text-white">
                                    <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                                </span>
                            @elseif ($isRejected)
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full bg-[#e11d48] text-white">
                                    <x-heroicon-o-x-mark class="size-[13px] stroke-[2.5]" />
                                </span>
                            @else
                                <span class="relative z-10 flex size-[24px] items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>
                            @endif
                        </div>

                        <div class="mt-[8px] grid grid-cols-3 text-[11px]">
                            <div class="text-left">
                                <p class="font-bold text-[#020617]">{{ __('portal.detail_step_received') }}</p>
                                <p class="mt-[1px] text-[#64748b]">{{ $formatShort($aspiration->created_at) }}</p>
                            </div>
                            <div class="text-center">
                                <p class="font-bold {{ $step2Active || $step2Done ? 'text-[#020617]' : 'text-[#64748b]' }}">
                                    {{ $isRejected ? __('portal.detail_step_checked') : __('portal.detail_step_processing') }}
                                </p>
                                <p class="mt-[1px] text-[#64748b]">{{ $formatShort($step2Time) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold {{ $isRejected ? 'text-[#9f1239]' : ($isResolved ? 'text-[#065f46]' : 'text-[#64748b]') }}">
                                    {{ $isRejected ? __('portal.detail_step_rejected') : __('portal.detail_step_done') }}
                                </p>
                                <p class="mt-[1px] text-[#64748b]">{{ $formatShort($step3Time) }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Keluhan Kamu --}}
                <section class="overflow-hidden rounded-[16px] border border-slate-200/90 bg-white shadow-[0_2px_5px_rgba(15,23,42,0.04)]">
                    <div class="p-[16px] lg:p-5">
                        <div class="flex items-center justify-between gap-[8px]">
                            <h2 class="text-[12px] font-bold text-[#020617] lg:text-[14px]">
                                {{ __('portal.detail_your_complaint') }}
                            </h2>
                            <span class="truncate text-[12px] font-semibold text-[#c2410c]">
                                {{ $aspiration->category?->name ?? '-' }}
                            </span>
                        </div>

                        @if (filled($aspiration->location))
                            <p class="mt-[6px] inline-flex items-center gap-[4px] text-[12px] font-medium text-[#64748b]">
                                <x-heroicon-o-map-pin class="size-[14px] shrink-0" />
                                <span>{{ $aspiration->location }}</span>
                            </p>
                        @endif

                        <div class="mt-[10px] rounded-[12px] border border-[#fde68a] bg-[#fefce8] p-[14px] lg:p-4">
                            <p
                                class="whitespace-pre-line text-[13.5px] font-medium leading-[21px] text-[#0f172a] lg:text-[14px] lg:leading-[22px]"
                                :class="expandedMemo ? '' : 'line-clamp-4 lg:line-clamp-none'"
                            >{{ $aspiration->memo }}</p>
                        </div>

                        @if ($submitterAttachments->isNotEmpty())
                            <div class="mt-[12px] space-y-[8px]">
                                <p class="text-[11.5px] font-bold text-[#64748b]">
                                    {{ __('portal.detail_submitter_attachment') }}
                                </p>
                                @foreach ($submitterAttachments as $attachment)
                                    @php $signedUrl = $attachment->signedUrl(); @endphp
                                    <div class="flex items-center justify-between gap-[10px] rounded-[12px] border border-slate-200/90 bg-[#f8fafc] px-[12px] py-[10px]">
                                        <div class="flex min-w-0 items-center gap-[8px]">
                                            <x-heroicon-o-paper-clip class="size-[16px] shrink-0 text-[#475569]" />
                                            <span class="truncate text-[12px] font-semibold text-[#0f172a]">
                                                {{ $attachment->original_name }} ({{ $attachment->formattedSize() }})
                                            </span>
                                        </div>
                                        @if ($attachment->isImage())
                                            <button
                                                type="button"
                                                @click="openLightbox(@js($signedUrl), @js($attachment->original_name))"
                                                class="shrink-0 text-[12px] font-bold text-[#c2410c] hover:text-[#9a3412]"
                                            >
                                                {{ __('portal.detail_open_photo') }}
                                            </button>
                                        @else
                                            <a
                                                href="{{ $signedUrl }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="shrink-0 text-[12px] font-bold text-[#c2410c] hover:text-[#9a3412]"
                                            >
                                                {{ __('portal.detail_open_document') }}
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if (mb_strlen($aspiration->memo) > 180)
                        <button
                            type="button"
                            @click="expandedMemo = !expandedMemo"
                            class="flex h-[44px] w-full items-center justify-between border-t border-[#f1f5f9] px-[16px] text-[12px] font-bold text-[#334155] transition hover:bg-slate-50 lg:hidden"
                        >
                            <span x-text="expandedMemo ? @js(__('portal.detail_read_less')) : @js(__('portal.detail_read_more'))">
                                {{ __('portal.detail_read_more') }}
                            </span>
                            <x-heroicon-o-chevron-down class="size-[16px] transition-transform" ::class="expandedMemo ? 'rotate-180' : ''" />
                        </button>
                    @endif
                </section>

                {{-- Status Feedback Card: Rejected (Figma 347:2) --}}
                @if ($isRejected)
                    <section class="rounded-[16px] border border-[#fecdd3] bg-[#fff1f2] p-[16px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5">
                        <div class="flex items-center justify-between gap-[8px]">
                            <h2 class="text-[14px] font-extrabold text-[#881337]">
                                {{ __('portal.detail_rejection_title') }}
                            </h2>
                            <span class="text-[12px] font-semibold text-[#9f1239]">
                                {{ $aspiration->decider?->name ?? __('portal.detail_rejection_actor') }}
                            </span>
                        </div>

                        @if ($aspiration->rejection_reason !== null)
                            <div class="mt-[10px]">
                                <span class="inline-flex rounded-[8px] border border-[#fda4af] bg-white px-[10px] py-[3px] text-[11.5px] font-bold text-[#9f1239]">
                                    {{ __('portal.detail_rejection_reason_label') }}: {{ $aspiration->rejection_reason->label() }}
                                </span>
                            </div>
                        @endif

                        @if (filled($aspiration->rejection_note))
                            <p class="mt-[10px] whitespace-pre-line text-[13px] font-medium leading-[20px] text-[#4c0519]">
                                {{ $aspiration->rejection_note }}
                            </p>
                        @endif

                        @if ($rejectionLetters->isNotEmpty())
                            <div class="mt-[12px] space-y-[8px]">
                                @foreach ($rejectionLetters as $letter)
                                    @php $letterUrl = $letter->signedUrl(); @endphp
                                    <a
                                        href="{{ $letterUrl }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="flex h-[46px] items-center justify-between gap-[10px] rounded-[12px] border border-[#fecdd3] bg-white px-[14px] text-[12px] font-bold text-[#9f1239] hover:bg-[#fff1f2]"
                                    >
                                        <span class="truncate">{{ $letter->original_name }} ({{ $letter->formattedSize() }})</span>
                                        <span class="shrink-0">{{ __('portal.detail_open_document') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Status Feedback Card: Resolved + Bukti Penyelesaian / Apresiasi (Figma 345:2 / D-18) --}}
                @if ($isResolved)
                    <section class="rounded-[16px] border p-[16px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5 {{ $aspiration->is_appreciation ? 'border-[#99f6e4] bg-[#f0fdfa]' : 'border-[#a7f3d0] bg-[#ecfdf5]' }}">
                        <div class="flex items-center justify-between gap-[8px]">
                            <h2 class="text-[14px] font-extrabold {{ $aspiration->is_appreciation ? 'text-[#115e59]' : 'text-[#064e3b]' }}">
                                {{ $aspiration->is_appreciation ? 'Apresiasi diterima' : __('portal.detail_resolution_title') }}
                            </h2>
                            <span class="text-[12px] font-semibold {{ $aspiration->is_appreciation ? 'text-[#0f766e]' : 'text-[#047857]' }}">
                                {{ __('portal.detail_resolution_actor') }}
                            </span>
                        </div>

                        <p class="mt-[10px] whitespace-pre-line text-[13px] font-medium leading-[20px] {{ $aspiration->is_appreciation ? 'text-[#134e4a]' : 'text-[#065f46]' }}">
                            {{ $resolutionNote }}
                        </p>

                        @if ($resolutionAttachments->isNotEmpty())
                            <div class="mt-[12px] space-y-[8px]">
                                @foreach ($resolutionAttachments as $evidence)
                                    @php $evidenceUrl = $evidence->signedUrl(); @endphp
                                    <div class="flex items-center justify-between gap-[10px] rounded-[12px] border border-[#a7f3d0] bg-white px-[14px] py-[12px]">
                                        <div class="flex min-w-0 items-center gap-[8px]">
                                            <x-heroicon-o-photo class="size-[18px] shrink-0 text-[#059669]" />
                                            <span class="truncate text-[12px] font-semibold text-[#0f172a]">
                                                {{ $evidence->original_name }} ({{ $evidence->formattedSize() }})
                                            </span>
                                        </div>
                                        @if ($evidence->isImage())
                                            <button
                                                type="button"
                                                @click="openLightbox(@js($evidenceUrl), @js($evidence->original_name))"
                                                class="shrink-0 text-[12px] font-bold text-[#047857] hover:text-[#065f46]"
                                            >
                                                {{ __('portal.detail_open_photo') }}
                                            </button>
                                        @else
                                            <a
                                                href="{{ $evidenceUrl }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="shrink-0 text-[12px] font-bold text-[#047857] hover:text-[#065f46]"
                                            >
                                                {{ __('portal.detail_open_document') }}
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Status Feedback Card: Approved / InProgress (Figma 346:2) --}}
                @if ($isProcessing)
                    <section class="rounded-[16px] border border-[#fed7aa] bg-[#fff7ed] p-[16px] shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:p-5">
                        <div class="flex items-center justify-between gap-[8px]">
                            <h2 class="text-[14px] font-extrabold text-[#9a3412]">
                                {{ __('portal.detail_progress_title') }}
                            </h2>
                            <span class="text-[12px] font-semibold text-[#c2410c]">
                                {{ $latestProgressLog?->actor?->primaryRole()?->label() ?? __('portal.detail_resolution_actor') }}
                            </span>
                        </div>
                        <p class="mt-[8px] whitespace-pre-line text-[13px] font-medium leading-[20px] text-[#7c2d12]">
                            {{ filled($latestProgressLog?->note) ? $latestProgressLog->note : __("portal.ticket_summary.{$status->value}") }}
                        </p>
                    </section>
                @endif
            </div>

            {{-- Kolom Kanan (Desktop: lg:col-span-5 lg:sticky lg:top-24): Stepper Status Vertikal + Timeline Log Progres --}}
            <div class="space-y-[16px] lg:col-span-5 lg:sticky lg:top-24">
                {{-- Vertical 3-Step Status Stepper (Desktop Only) --}}
                <section class="hidden rounded-[16px] border border-slate-200/90 bg-white p-5 shadow-[0_2px_5px_rgba(15,23,42,0.04)] lg:block">
                    <h2 class="text-[14px] font-extrabold text-[#020617]">
                        Tahap penanganan
                    </h2>

                    <ol class="mt-4 space-y-0">
                        {{-- Step 1: Diterima --}}
                        <li class="relative flex items-start gap-3.5 pb-5">
                            <span aria-hidden="true" class="absolute left-[11px] top-[24px] h-[calc(100%-20px)] w-[2px] {{ $step2Active || $step2Done ? ($isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]') : 'bg-slate-200' }}"></span>
                            <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full bg-[#10b981] text-white">
                                <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="text-[13px] font-bold leading-[18px] text-[#020617]">
                                    {{ __('portal.detail_step_received') }}
                                </p>
                                <p class="mt-0.5 font-mono text-[11.5px] text-[#64748b]">
                                    {{ $formatShort($aspiration->created_at) }}
                                </p>
                            </div>
                        </li>

                        {{-- Step 2: Diproses / Diperiksa --}}
                        <li class="relative flex items-start gap-3.5 pb-5">
                            <span aria-hidden="true" class="absolute left-[11px] top-[24px] h-[calc(100%-20px)] w-[2px] {{ $step3Done ? ($isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]') : 'bg-slate-200' }}"></span>
                            @if ($step2Done)
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full {{ $isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]' }} text-white">
                                    <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                                </span>
                            @elseif ($step2Active)
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full border-2 border-[#f97316] bg-[#fff7ed]">
                                    <span class="size-[8px] rounded-full bg-[#f97316]"></span>
                                </span>
                            @else
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>
                            @endif
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="text-[13px] font-bold leading-[18px] {{ $step2Active || $step2Done ? 'text-[#020617]' : 'text-[#64748b]' }}">
                                    {{ $isRejected ? __('portal.detail_step_checked') : __('portal.detail_step_processing') }}
                                </p>
                                <p class="mt-0.5 font-mono text-[11.5px] text-[#64748b]">
                                    {{ $formatShort($step2Time) }}
                                </p>
                            </div>
                        </li>

                        {{-- Step 3: Selesai / Ditolak --}}
                        <li class="relative flex items-start gap-3.5">
                            @if ($isResolved)
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full bg-[#10b981] text-white">
                                    <x-heroicon-o-check class="size-[13px] stroke-[2.5]" />
                                </span>
                            @elseif ($isRejected)
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full bg-[#e11d48] text-white">
                                    <x-heroicon-o-x-mark class="size-[13px] stroke-[2.5]" />
                                </span>
                            @else
                                <span class="relative z-10 flex size-[24px] shrink-0 items-center justify-center rounded-full border-2 border-slate-200 bg-white"></span>
                            @endif
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="text-[13px] font-bold leading-[18px] {{ $isRejected ? 'text-[#9f1239]' : ($isResolved ? 'text-[#065f46]' : 'text-[#64748b]') }}">
                                    {{ $isRejected ? __('portal.detail_step_rejected') : __('portal.detail_step_done') }}
                                </p>
                                <p class="mt-0.5 font-mono text-[11.5px] text-[#64748b]">
                                    {{ $formatShort($step3Time) }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>

                {{-- Riwayat Proses Timeline (aspiration_logs) --}}
                <section class="overflow-hidden rounded-[16px] border border-slate-200/90 bg-white shadow-[0_2px_5px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between border-b border-[#f1f5f9] px-[16px] py-[12px]">
                        <div class="flex items-center gap-[6px]">
                            <x-heroicon-o-clock class="size-[16px] text-[#64748b]" />
                            <h2 class="text-[14px] font-extrabold text-[#020617]">
                                {{ __('portal.detail_timeline_title') }}
                            </h2>
                        </div>
                        <span class="text-[12px] font-semibold text-[#64748b]">
                            {{ __('portal.detail_timeline_count', ['count' => $logsDesc->count()]) }}
                        </span>
                    </div>

                    <ol class="divide-y divide-[#f1f5f9]">
                        @foreach ($logsDesc as $log)
                            @php
                                $logTime = CarbonImmutable::parse($log->created_at)->setTimezone($timezone)->locale('id');
                                $actorLabel = $log->actor?->primaryRole()?->label() ?? $log->actor?->name ?? 'Sistem';
                            @endphp
                            <li class="flex items-start gap-[12px] px-[16px] py-[14px]">
                                <span class="mt-[4px] flex size-[12px] shrink-0 items-center justify-center rounded-full {{ $loop->first ? 'bg-[#f97316]' : 'bg-slate-300' }}"></span>

                                <div class="min-w-0 flex-1">
                                    <p class="text-[11.5px] font-semibold text-[#64748b]">
                                        {{ $actorLabel }}
                                        @if ($log->actor !== null)
                                            · {{ $log->actor->name }}
                                        @endif
                                    </p>
                                    <p class="mt-[2px] text-[13px] font-bold text-[#020617]">
                                        {{ $log->to_status->label() }}
                                    </p>
                                    @if (filled($log->note))
                                        <p class="mt-[3px] whitespace-pre-line text-[12.5px] font-medium leading-[18px] text-[#475569]">
                                            {{ $log->note }}
                                        </p>
                                    @endif
                                </div>

                                <div class="shrink-0 text-right font-mono text-[11px] leading-[16px] text-[#64748b]">
                                    <p class="font-bold text-[#334155]">{{ $logTime->format('H.i') }}</p>
                                    <p>{{ $logTime->translatedFormat('d M Y') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        </div>

        {{-- Lightbox Modal for Signed Image Evidence --}}
        <div
            x-show="lightboxOpen"
            x-cloak
            @keydown.escape.window="lightboxOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-[16px] backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            :aria-label="lightboxTitle"
        >
            <div @click.outside="lightboxOpen = false" class="w-full max-w-[360px] overflow-hidden rounded-[16px] bg-white shadow-2xl lg:max-w-2xl">
                <div class="flex items-center justify-between gap-[10px] border-b border-slate-200 px-[14px] py-[10px]">
                    <p class="truncate text-[13px] font-bold text-[#020617]" x-text="lightboxTitle"></p>
                    <button
                        type="button"
                        @click="lightboxOpen = false"
                        aria-label="{{ __('portal.detail_close_lightbox') }}"
                        class="inline-flex size-[36px] shrink-0 items-center justify-center rounded-[10px] border border-slate-200 text-[#334155] hover:bg-slate-50"
                    >
                        <x-heroicon-o-x-mark class="size-[18px]" />
                    </button>
                </div>
                <div class="bg-slate-100 p-[12px]">
                    <img :src="lightboxSrc" :alt="lightboxTitle" class="max-h-[70vh] w-full rounded-[10px] object-contain" />
                </div>
            </div>
        </div>
    </div>
</x-pengirim-layout>
