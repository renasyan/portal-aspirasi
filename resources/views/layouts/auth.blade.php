<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? __('auth.header_title') }} — {{ __('auth.school_name') }}</title>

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
        <div class="flex min-h-screen w-full flex-col items-center">
            <div class="flex min-h-screen w-full max-w-[390px] flex-col px-[20px] pb-[24px] pt-[16px] lg:max-w-5xl lg:justify-center lg:px-8 lg:py-10">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
