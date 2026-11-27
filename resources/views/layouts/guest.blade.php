<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'PWG') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen flex">

            {{-- Left panel --}}
            <div class="hidden lg:flex lg:w-5/12 relative flex-col justify-between p-12 overflow-hidden">
                <img src="{{ asset('login.jpg') }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-slate-900/60"></div>

                <div class="relative">
                    <img src="{{ asset('logo.png') }}" alt="PWG" class="h-16">
                </div>

                <div class="relative">
                    <p class="text-white text-2xl mt-2">PWG Responde</p>
                </div>
            </div>

            {{-- Right panel --}}
            <div class="flex-1 flex items-center justify-center p-8 bg-white">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </div>

        </div>
    </body>
</html>
