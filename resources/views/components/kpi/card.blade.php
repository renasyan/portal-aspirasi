{{-- Summary KPI card (Figma 404:703). Tone colors the value: default · danger · success. --}}
@props([
    'code',
    'title',
    'value',
    'unit' => null,
    'tone' => 'default',
])

<article {{ $attributes->merge(['class' => 'flex flex-col gap-[8px] rounded-[14px] border border-slate-200/90 bg-white px-[20px] py-[18px]']) }}>
    <p class="font-mono text-[11px] font-bold text-[#c2410c]">{{ $code }}</p>
    <h3 class="text-[13.5px] font-bold leading-[1.3] text-[#020617]">{{ $title }}</h3>
    <p class="flex items-baseline gap-[5px]">
        <span @class([
            'tabular-nums text-[30px] font-extrabold leading-none tracking-[-0.6px]',
            'text-[#020617]' => $tone === 'default',
            'text-[#be123c]' => $tone === 'danger',
            'text-[#047857]' => $tone === 'success',
        ])>{{ $value }}</span>
        @if ($unit)
            <span class="text-[12px] font-medium text-[#475569]">{{ $unit }}</span>
        @endif
    </p>
    {{ $slot }}
</article>
