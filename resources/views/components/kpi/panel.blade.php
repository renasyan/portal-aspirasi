{{-- KPI chart panel (Figma 404:884): code + title, subtitle, content, optional insight strip. --}}
@props([
    'code',
    'title',
    'subtitle' => null,
    'insight' => null,
    'insightTone' => 'peach',
])

<section {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-[14px] rounded-[18px] border border-[#f1ebe3] bg-white px-[22px] py-[20px] shadow-[0px_2px_10px_0px_rgba(102,64,26,0.06)]']) }}>
    <header class="flex flex-col gap-[3px]">
        <h3 class="flex flex-wrap items-baseline gap-x-[6px] font-bold">
            <span class="text-[12px] text-[#f47c20]">{{ $code }}</span>
            <span class="text-[15.5px] text-[#1f1f1f]">{{ $title }}</span>
        </h3>
        @if ($subtitle)
            <p class="text-[12px] text-[#6f6f6f]">{{ $subtitle }}</p>
        @endif
    </header>

    <div class="min-w-0 flex-1">
        {{ $slot }}
    </div>

    @if ($insight)
        <p @class([
            'rounded-[12px] px-[14px] py-[10px] text-[12.5px] font-semibold',
            'bg-[#fff1e4] text-[#b45309]' => $insightTone === 'peach',
            'bg-[#e6f4ea] text-[#1f7a3d]' => $insightTone === 'green',
            'bg-[#fdecec] text-[#b42323]' => $insightTone === 'red',
        ])>{{ $insight }}</p>
    @endif
</section>
