{{-- KPI chart panel (Figma 404:884): code + title, subtitle, content, optional insight strip. --}}
@props([
    'code',
    'title',
    'subtitle' => null,
    'insight' => null,
    'insightTone' => 'peach',
])

<section {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-[14px] rounded-[16px] border border-slate-200/90 bg-white px-[22px] py-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]']) }}>
    <header class="flex flex-col gap-[3px]">
        <h3 class="flex flex-wrap items-baseline gap-x-[6px] font-bold">
            <span class="font-mono text-[12px] text-[#c2410c]">{{ $code }}</span>
            <span class="text-[15.5px] font-extrabold text-[#020617]">{{ $title }}</span>
        </h3>
        @if ($subtitle)
            <p class="text-[12.5px] font-medium text-[#475569]">{{ $subtitle }}</p>
        @endif
    </header>

    <div class="min-w-0 flex-1">
        {{ $slot }}
    </div>

    @if ($insight)
        <p @class([
            'rounded-[12px] border px-[14px] py-[10px] text-[12.5px] font-semibold',
            'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412]' => $insightTone === 'peach',
            'border-[#a7f3d0] bg-[#ecfdf5] text-[#065f46]' => $insightTone === 'green',
            'border-[#fecdd3] bg-[#fff1f2] text-[#9f1239]' => $insightTone === 'red',
        ])>{{ $insight }}</p>
    @endif
</section>
