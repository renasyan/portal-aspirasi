@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'space-y-1 text-[12px] font-semibold leading-[16px] text-[#dc2626]']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-[6px]">
                <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                <span>{{ $message }}</span>
            </li>
        @endforeach
    </ul>
@endif
