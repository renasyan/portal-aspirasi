<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700,800|caveat:700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-screen font-sans text-[#0f172a] antialiased"
        style="background-color: #f8fafc; background-image: radial-gradient(429px 236px at 50% 0%, rgba(254, 215, 170, 0.34) 0%, rgba(254, 225, 191, 0.22) 25%, rgba(255, 247, 237, 0.12) 55%, rgba(255, 247, 237, 0) 100%);"
    >
        <div class="flex min-h-screen flex-col items-center px-[20px] py-[24px] sm:justify-center">
            <div class="flex items-center gap-3">
                <a href="/" class="flex size-[44px] items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed]">
                    <img
                        src="{{ asset('images/auth/header-school-badge.svg') }}"
                        width="20"
                        height="20"
                        alt="{{ __('auth.school_name') }}"
                        class="block shrink-0"
                    />
                </a>
                <div>
                    <p class="text-[14px] font-extrabold leading-[17.5px] tracking-[-0.35px] text-[#020617]">
                        Portal Aspirasi
                    </p>
                    <p class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                        {{ __('auth.school_name') }}
                    </p>
                </div>
            </div>

            <div class="mt-6 w-full max-w-[440px] overflow-hidden rounded-[16px] border border-slate-200/80 bg-white px-6 py-5 shadow-[0_10px_15px_rgba(15,23,42,0.07),0_2px_4px_rgba(15,23,42,0.03)]">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
