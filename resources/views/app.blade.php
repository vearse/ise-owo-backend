<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Ise Owo — Skilled Hands for Your Home. Book verified artisans for cleaning, repairs, cooking, and more across Nigeria.">
        <meta name="theme-color" content="#1A6B4A">
        <title inertia>{{ config('app.name', 'Ise Owo') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|dm-sans:400,500,600,700" rel="stylesheet" />
        @viteReactRefresh
        @vite(['resources/js/app.tsx'])
        @inertiaHead
    </head>
    {{-- was bg-stone-50 text-stone-900 --}}
    <body class="min-h-full font-sans antialiased bg-neutral-50 text-neutral-900">
        @inertia
    </body>
</html>
