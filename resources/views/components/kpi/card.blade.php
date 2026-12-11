{{-- Summary KPI card (Figma 404:703). Tone colors the value: default · danger · success. --}}
@props([
    'code',
    'title',
    'value',
    'unit' => null,
    'tone' => 'default',
])

<article {{ $attributes->merge(['class' => 'flex flex-col gap-[8px] rounded-[18px] border border-[#f1ebe3] bg-white px-[22px] py-[20px] shadow-[0px_2px_10px_0px_rgba(102,64,26,0.06)]']) }}>
    <p class="text-[11px] font-bold text-[#f47c20]">{{ $code }}</p>
    <h3 class="text-[13.5px] font-bold leading-[1.3] text-[#1f1f1f]">{{ $title }}</h3>
    <p class="flex items-baseline gap-[5px]">
        <span @class([
            'text-[32px] font-extrabold leading-none',
            'text-[#1f1f1f]' => $tone === 'default',
            'text-[#e03a3a]' => $tone === 'danger',
            'text-[#2fa356]' => $tone === 'success',
        ])>{{ $value }}</span>
        @if ($unit)
            <span class="text-[12px] font-medium text-[#6f6f6f]">{{ $unit }}</span>
        @endif
    </p>
    {{ $slot }}
</article>
