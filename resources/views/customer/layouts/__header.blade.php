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

    <link rel="icon" type="image/png" href="{{ asset('assets/customer/img/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://use.fontawesome.com/releases/v6.5.2/css/all.css" rel="stylesheet">
    <link href="{{ asset('assets/customer/lib/animate/animate.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/customer/lib/lightbox/css/lightbox.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/customer/lib/owlcarousel/assets/owl.carousel.min.css') }}" rel="stylesheet">

    <link href="{{ asset('assets/customer/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/customer/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/customer/css/customer-responsive.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/customer/css/customer-modern.css') }}?v=20260802-1" rel="stylesheet">

    @stack('styles')
</head>
