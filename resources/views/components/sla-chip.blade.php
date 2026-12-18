<span {{ $attributes->merge([
    'class' => 'inline-flex items-center whitespace-nowrap rounded-[8px] border px-[10px] py-[2px] text-[11px] font-bold leading-[16.5px] '.$chipClasses(),
]) }}>
    {{ str_replace(' · ', ', ', $sla->label) }}
</span>
