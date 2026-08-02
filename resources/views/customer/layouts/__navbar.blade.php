@php
    $cartCount = collect(session('cart', []))->sum('quantity');

    $isCatalogMenuActive =
        request()->routeIs('catalog') ||
        request()->routeIs('catalog.show') ||
        request()->routeIs('accessories.index') ||
        request()->routeIs('rias.index');

    $isRecommendationActive = request()->routeIs('recommendation.*');
    $isOrderTrackingActive = request()->routeIs('order.track.*');
    $isCartActive = request()->routeIs('cart.*') || request()->routeIs('checkout.*');
@endphp

<header class="container-fluid fixed-top px-0 brand-navbar">
    <div class="container">
        <nav class="navbar navbar-expand-xl" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="navbar-brand brand-logo d-flex align-items-center gap-3 text-decoration-none">
                <span class="brand-monogram" aria-hidden="true">Q</span>
                <span class="brand-wordmark">
                    <strong class="brand-title d-block">Quin Salon</strong>
                    <small class="brand-subtitle d-block">Rent · Style · Celebrate</small>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2 d-xl-none ms-auto">
                <a
                    href="{{ route('cart.index') }}"
                    class="btn btn-icon-soft qs-nav-icon position-relative rounded-circle {{ $isCartActive ? 'active is-current' : '' }}"
                    aria-label="Keranjang, {{ $cartCount }} item"
                    @if($isCartActive) aria-current="page" @endif
                >
                    <i class="fa fa-bag-shopping" aria-hidden="true"></i>
                    @if($cartCount > 0)
                        <span class="position-absolute badge rounded-pill bg-danger badge-notification">
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>

                <button
                    class="navbar-toggler btn-icon-soft border-0 shadow-none rounded-circle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#navbarCollapse"
                    aria-controls="navbarCollapse"
                    aria-expanded="false"
                    aria-label="Buka navigasi"
                >
                    <span class="fa fa-bars" aria-hidden="true"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="navbarCollapse">
                <div class="navbar-nav mx-xl-auto align-items-xl-center">
                    <a
                        href="{{ route('home') }}"
                        class="nav-item nav-link nav-brand-link {{ request()->routeIs('home') ? 'active is-current' : '' }}"
                        @if(request()->routeIs('home')) aria-current="page" @endif
                    >
                        Beranda
                    </a>

                    <div class="nav-item dropdown">
                        <a
                            href="{{ route('catalog') }}"
                            class="nav-link nav-brand-link dropdown-toggle {{ $isCatalogMenuActive ? 'active is-current' : '' }}"
                            id="catalogDropdown"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            Katalog
                        </a>

                        <ul class="dropdown-menu qs-nav-dropdown" aria-labelledby="catalogDropdown">
                            <li>
                                <a
                                    href="{{ route('catalog') }}"
                                    class="dropdown-item {{ request()->routeIs('catalog') || request()->routeIs('catalog.show') ? 'active' : '' }}"
                                    @if(request()->routeIs('catalog') || request()->routeIs('catalog.show')) aria-current="page" @endif
                                >
                                    <span class="qs-dropdown-icon"><i class="fa fa-shirt"></i></span>
                                    <span><strong>Pakaian</strong><small>Adat, karnaval, dan lainnya</small></span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('accessories.index') }}"
                                    class="dropdown-item {{ request()->routeIs('accessories.index') ? 'active' : '' }}"
                                    @if(request()->routeIs('accessories.index')) aria-current="page" @endif
                                >
                                    <span class="qs-dropdown-icon"><i class="fa fa-crown"></i></span>
                                    <span><strong>Aksesoris</strong><small>Pelengkap penampilan</small></span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('rias.index') }}"
                                    class="dropdown-item {{ request()->routeIs('rias.index') ? 'active' : '' }}"
                                    @if(request()->routeIs('rias.index')) aria-current="page" @endif
                                >
                                    <span class="qs-dropdown-icon"><i class="fa fa-wand-magic-sparkles"></i></span>
                                    <span><strong>Jasa rias</strong><small>Layanan untuk berbagai acara</small></span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <a
                        href="{{ route('recommendation.index') }}"
                        class="nav-item nav-link nav-brand-link {{ $isRecommendationActive ? 'active is-current' : '' }}"
                        @if($isRecommendationActive) aria-current="page" @endif
                    >
                        Rekomendasi
                    </a>

                    <a
                        href="{{ route('order.track.index') }}"
                        class="nav-item nav-link nav-brand-link {{ $isOrderTrackingActive ? 'active is-current' : '' }}"
                        @if($isOrderTrackingActive) aria-current="page" @endif
                    >
                        Cek Pesanan
                    </a>

                    <a href="#footer" class="nav-item nav-link nav-brand-link">Kontak</a>
                </div>

                <div class="qs-nav-actions d-xl-flex align-items-center gap-2">
                    <a
                        href="{{ route('cart.index') }}"
                        class="btn btn-icon-soft qs-desktop-cart position-relative rounded-circle d-none d-xl-inline-flex {{ $isCartActive ? 'active is-current' : '' }}"
                        aria-label="Keranjang, {{ $cartCount }} item"
                        @if($isCartActive) aria-current="page" @endif
                    >
                        <i class="fa fa-bag-shopping" aria-hidden="true"></i>
                        @if($cartCount > 0)
                            <span class="position-absolute badge rounded-pill bg-danger badge-notification">
                                {{ $cartCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('recommendation.index') }}" class="btn btn-brand qs-nav-cta rounded-pill {{ $isRecommendationActive ? 'is-current' : '' }}">
                        Cari Paket
                        <i class="fa fa-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </nav>
    </div>
</header>
