<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Ise Owo — Skilled Hands for Your Home. Book verified artisans for cleaning, repairs, cooking, and more across Nigeria.">
        <meta name="theme-color" content="#1A6B4A">
        <link rel="icon" href="/images/favicon/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/favicon-16x16.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/images/favicon/apple-touch-icon.png">
        <link rel="manifest" href="/images/favicon/site.webmanifest">
        <title inertia>{{ config('app.name', 'Ise Owo') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|manrope:400,500,600,700" rel="stylesheet" />
        @viteReactRefresh
        @vite(['resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="min-h-full font-sans antialiased bg-white text-neutral-900">
        @inertia
    </body>
</html>
