@props(['paginator'])

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-end gap-[6px]">
        {{-- Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <span class="inline-flex h-[36px] cursor-not-allowed items-center gap-[4px] rounded-[10px] border border-slate-200 bg-slate-50 px-[12px] text-[13px] font-semibold text-[#94a3b8]">
                <x-heroicon-o-chevron-left class="size-[15px]" />
                <span>Sebelumnya</span>
            </span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                rel="prev"
                class="inline-flex h-[36px] items-center gap-[4px] rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-bold text-[#1e293b] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                <x-heroicon-o-chevron-left class="size-[15px]" />
                <span>Sebelumnya</span>
            </a>
        @endif

        {{-- Page numbers --}}
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $start = max(1, $current - 2);
            $end = min($last, $current + 2);
        @endphp

        @if ($start > 1)
            <a
                href="{{ $paginator->url(1) }}"
                class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 bg-white text-[13px] font-bold text-[#334155] transition hover:border-slate-300 hover:bg-slate-50"
            >
                1
            </a>
            @if ($start > 2)
                <span class="px-[4px] text-[13px] font-semibold text-[#64748b]">…</span>
            @endif
        @endif

        @for ($page = $start; $page <= $end; $page++)
            @if ($page === $current)
                <span
                    aria-current="page"
                    class="inline-flex size-[36px] items-center justify-center rounded-[10px] bg-[#f97316] text-[13px] font-extrabold text-[#0f172a] shadow-[0_4px_10px_-2px_rgba(249,115,22,0.45)]"
                >
                    {{ $page }}
                </span>
            @else
                <a
                    href="{{ $paginator->url($page) }}"
                    class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 bg-white text-[13px] font-bold text-[#334155] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    {{ $page }}
                </a>
            @endif
        @endfor

        @if ($end < $last)
            @if ($end < $last - 1)
                <span class="px-[4px] text-[13px] font-semibold text-[#64748b]">…</span>
            @endif
            <a
                href="{{ $paginator->url($last) }}"
                class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 bg-white text-[13px] font-bold text-[#334155] transition hover:border-slate-300 hover:bg-slate-50"
            >
                {{ $last }}
            </a>
        @endif

        {{-- Berikutnya --}}
        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                rel="next"
                class="inline-flex h-[36px] items-center gap-[4px] rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-bold text-[#1e293b] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
            >
                <span>Berikutnya</span>
                <x-heroicon-o-chevron-right class="size-[15px]" />
            </a>
        @else
            <span class="inline-flex h-[36px] cursor-not-allowed items-center gap-[4px] rounded-[10px] border border-slate-200 bg-slate-50 px-[12px] text-[13px] font-semibold text-[#94a3b8]">
                <span>Berikutnya</span>
                <x-heroicon-o-chevron-right class="size-[15px]" />
            </span>
        @endif
    </nav>
@endif
