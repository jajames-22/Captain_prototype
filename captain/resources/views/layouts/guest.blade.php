<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Captain — Navigate your research' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="captain-auth-bg relative min-h-screen overflow-x-hidden font-sans text-gray-900 antialiased">
    {{-- Decorative SVG triangle halftone & giant faint CAPTAIN watermark matching UI Sample 1 --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden select-none" aria-hidden="true">
        <svg class="absolute inset-0 h-full w-full opacity-45" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="captain-triangles" width="36" height="36" patternUnits="userSpaceOnUse">
                    <polygon points="18,6 28,24 8,24" fill="#c4b5fd" fill-opacity="0.38" />
                </pattern>
            </defs>
            <rect width="38%" height="44%" x="0" y="56%" fill="url(#captain-triangles)" />
            <rect width="36%" height="46%" x="64%" y="0" fill="url(#captain-triangles)" />
        </svg>
        <div class="absolute -top-8 left-4 text-[14rem] leading-none font-extrabold tracking-tight text-purple-300/25">
            CAP
        </div>
        <div class="absolute right-4 -bottom-10 text-[14rem] leading-none font-extrabold tracking-tight text-purple-300/25">
            TAIN
        </div>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-8">
        {{-- Brand Lockup --}}
        <a href="{{ route('login') }}" class="mb-6 flex items-center gap-3">
            <img src="{{ asset('Captain Logo.png') }}" alt="Captain Logo" class="h-14 w-14 object-contain drop-shadow-xs">
            <div>
                <div class="text-3xl leading-tight font-extrabold tracking-tight text-[#3B1E77]">Captain</div>
                <div class="text-xs font-medium text-[#5B21B6]">Navigate your research</div>
            </div>
        </a>

        {{ $slot }}
    </div>
</body>
</html>

