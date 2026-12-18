@php
    $cardClasses = 'flex h-full w-full flex-col rounded-[16px] border border-slate-200/90 bg-white p-[16px] text-left shadow-[0_2px_5px_rgba(15,23,42,0.04)] transition';
    $stage = $progressStage();
    $isRejected = $stage === -1;
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => $cardClasses.' hover:border-[#fed7aa] hover:shadow-[0_6px_16px_rgba(15,23,42,0.06)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60']) }}
    >
@else
    <article {{ $attributes->merge(['class' => $cardClasses]) }}>
@endif
        {{-- Top Row: Prominent Title + Status Badge --}}
        <div class="flex items-start justify-between gap-[10px]">
            <h3 class="min-w-0 flex-1 line-clamp-2 text-[14.5px] font-extrabold leading-[20px] text-[#020617]">
                {{ $headline() }}
            </h3>
            <x-status-badge :status="$aspiration->status" class="shrink-0" />
        </div>

        {{-- Meta Row: Category · Location --}}
        @if ($metaLine() !== '')
            <p class="mt-[6px] truncate text-[12px] font-medium leading-[16px] text-[#475569]">
                {{ $metaLine() }}
            </p>
        @endif

        {{-- Compact Ticket ID (single-line, secondary) + Created Date --}}
        <div class="mt-[6px] flex flex-wrap items-center gap-x-[6px] gap-y-[2px] text-[11px] leading-[16px] text-[#64748b]">
            <span class="whitespace-nowrap font-mono font-semibold text-[#475569]">#{{ $aspiration->ticket_code }}</span>
            <span class="text-[#cbd5e1]" aria-hidden="true">·</span>
            <time datetime="{{ $isoDate() }}" class="whitespace-nowrap">
                {{ $formattedDate() }}
            </time>
        </div>

        {{-- Mini 3-Step Progress Bar (Diterima -> Diproses -> Selesai/Ditolak) --}}
        <div class="mt-[12px] rounded-[10px] bg-slate-50/90 px-[10px] py-[8px]">
            <div class="flex items-center gap-[4px]" aria-hidden="true">
                <span class="h-[4px] flex-1 rounded-full {{ $isRejected ? 'bg-[#e11d48]' : 'bg-[#10b981]' }}"></span>
                <span class="h-[4px] flex-1 rounded-full {{ $isRejected ? 'bg-[#e11d48]' : ($stage >= 2 ? 'bg-[#10b981]' : ($stage === 1 ? 'bg-[#fed7aa]' : 'bg-slate-200')) }}"></span>
                <span class="h-[4px] flex-1 rounded-full {{ $isRejected ? 'bg-[#e11d48]' : ($stage >= 3 ? 'bg-[#10b981]' : 'bg-slate-200') }}"></span>
            </div>
            <div class="mt-[5px] flex items-center justify-between gap-[6px] text-[10.5px] font-semibold leading-[14px]">
                <span class="{{ $isRejected ? 'text-[#9f1239]' : 'text-[#065f46]' }}">
                    {{ __('portal.detail_step_received') }}
                </span>
                <span class="{{ $isRejected ? 'text-[#9f1239]' : ($stage >= 2 ? 'text-[#065f46]' : 'text-[#64748b]') }}">
                    {{ $isRejected ? __('portal.detail_step_checked') : __('portal.detail_step_processing') }}
                </span>
                <span class="{{ $isRejected ? 'text-[#9f1239]' : ($stage >= 3 ? 'text-[#065f46]' : 'text-[#64748b]') }}">
                    {{ $isRejected ? __('portal.detail_step_rejected') : __('portal.detail_step_done') }}
                </span>
            </div>
        </div>

        {{-- Informative Current Status + Last Updated --}}
        <div class="mt-auto pt-[12px]">
            <div class="border-t border-[#f1f5f9] pt-[10px]">
                <p class="line-clamp-2 text-[12px] font-medium leading-[17px] text-[#334155]">
                    {{ $footerSummary() }}
                </p>
                <p class="mt-[4px] text-[11px] font-medium text-[#64748b]">
                    {{ __('portal.ticket_updated_at', ['date' => $updatedAtFormatted()]) }}
                </p>
            </div>
        </div>
@if ($href)
    </a>
@else
    </article>
@endif
