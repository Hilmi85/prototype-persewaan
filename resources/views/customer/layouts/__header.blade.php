<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Quin Salon')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="keywords" content="Quin Salon, persewaan pakaian adat, pakaian karnaval, jasa rias, aksesoris, paket rias">
    <meta name="description" content="Website persewaan pakaian adat dan karnaval, jasa rias, serta rekomendasi paket Quin Salon.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#153b36">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
        media="print"
        onload="this.media='all'"
    >
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>

    <link
        href="{{ asset('assets/admin/extensions/@fortawesome/fontawesome-free/css/all.min.css') }}"
        rel="stylesheet"
        media="print"
        onload="this.media='all'"
    >
    <noscript>
        <link href="{{ asset('assets/admin/extensions/@fortawesome/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    </noscript>

    <style>
        @font-face {
            font-family: "Font Awesome 5 Free";
            font-style: normal;
            font-weight: 900;
            font-display: swap;
            src: url("{{ asset('assets/admin/extensions/@fortawesome/fontawesome-free/webfonts/fa-solid-900.woff2') }}") format("woff2");
        }

        @font-face {
            font-family: "Font Awesome 5 Brands";
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url("{{ asset('assets/admin/extensions/@fortawesome/fontawesome-free/webfonts/fa-brands-400.woff2') }}") format("woff2");
        }

        .fa-arrows-rotate::before { content: "\f021"; }
        .fa-arrow-up-right-from-square::before { content: "\f35d"; }
        .fa-bag-shopping::before { content: "\f290"; }
        .fa-calendar-days::before { content: "\f073"; }
        .fa-calendar-xmark::before { content: "\f273"; }
        .fa-cart-shopping::before { content: "\f07a"; }
        .fa-circle-check::before { content: "\f058"; }
        .fa-circle-exclamation::before { content: "\f06a"; }
        .fa-circle-info::before { content: "\f05a"; }
        .fa-clock-rotate-left::before { content: "\f1da"; }
        .fa-face-frown-open::before { content: "\f57a"; }
        .fa-gears::before { content: "\f085"; }
        .fa-house::before { content: "\f015"; }
        .fa-location-dot::before { content: "\f3c5"; }
        .fa-magnifying-glass::before { content: "\f002"; }
        .fa-mobile-screen::before { content: "\f3cd"; }
        .fa-rotate::before { content: "\f2f1"; }
        .fa-rotate-left::before { content: "\f2ea"; }
        .fa-shield-halved::before { content: "\f3ed"; }
        .fa-shirt::before { content: "\f553"; }
        .fa-sliders::before { content: "\f1de"; }
        .fa-sparkles::before { content: "\f005"; }
        .fa-triangle-exclamation::before,
        .fa-warning::before { content: "\f071"; }
        .fa-user-group::before { content: "\f0c0"; }
        .fa-wand-magic-sparkles::before { content: "\f0d0"; }
    </style>

    @php
        $customerStylesheet = request()->routeIs('home')
            ? 'assets/customer/css/customer.home.min.css'
            : 'assets/customer/css/customer.bundle.min.css';
    @endphp
    <link href="{{ asset($customerStylesheet) }}?v={{ filemtime(public_path($customerStylesheet)) }}" rel="stylesheet">

    @stack('styles')
    @stack('preloads')
</head>
