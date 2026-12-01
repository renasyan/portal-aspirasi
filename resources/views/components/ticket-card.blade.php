@php
    $cardClasses = 'block w-full rounded-[16px] border border-slate-200/90 bg-white p-[16px] text-left shadow-[0_2px_5px_rgba(15,23,42,0.04)] transition';
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        {{ $attributes->merge(['class' => $cardClasses.' hover:border-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60']) }}
    >
@else
    <article {{ $attributes->merge(['class' => $cardClasses]) }}>
@endif
        <div class="flex items-center justify-between gap-[8px]">
            <div class="flex min-w-0 items-center gap-[6px] font-mono text-[11px] leading-[16.5px]">
                <span class="font-bold text-[#0f172a]">#{{ $aspiration->ticket_code }}</span>
                <span class="text-[#cbd5e1]" aria-hidden="true">·</span>
                <time datetime="{{ $isoDate() }}" class="text-[#64748b]">
                    {{ $formattedDate() }}
                </time>
            </div>

            <x-status-badge :status="$aspiration->status" class="shrink-0" />
        </div>

        <h3 class="mt-[6px] line-clamp-2 text-[14px] font-extrabold leading-[19.25px] text-[#020617]">
            {{ $headline() }}
        </h3>

        @if ($metaLine() !== '')
            <p class="mt-[2px] truncate text-[12px] font-medium leading-[16px] text-[#64748b]">
                {{ $metaLine() }}
            </p>
        @endif

        <div class="mt-[10px] border-t border-[#f1f5f9] pt-[10px]">
            <p class="truncate text-[12px] font-medium leading-[16px] text-[#475569]">
                {{ $footerSummary() }}
            </p>
        </div>
@if ($href)
    </a>
@else
    </article>
@endif
