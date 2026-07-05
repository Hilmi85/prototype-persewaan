@include('customer.layouts.__header')

<body data-qs-theme="cream">
    <div id="spinner" class="show w-100 vh-100 bg-white position-fixed top-0 start-0 d-flex align-items-center justify-content-center">
        <div class="text-center">
            <div class="spinner-border text-brand mb-3" role="status" aria-hidden="true"></div>
            <div class="fw-bold text-brand-dark">Memuat Quin Salon...</div>
        </div>
    </div>

    @include('customer.layouts.__navbar')

    <main class="min-vh-content">
        @yield('content')
    </main>

    @include('customer.layouts.__footer')

    {{-- @php
        $mobileCartCount = collect(session('cart', []))->sum('quantity');

        $mobileCatalogActive =
            request()->routeIs('catalog') ||
            request()->routeIs('catalog.show') ||
            request()->routeIs('accessories.index') ||
            request()->routeIs('rias.index');
    @endphp --}}

    {{-- <nav class="customer-mobile-bottom-nav d-md-none" aria-label="Navigasi customer mobile">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="fa fa-house"></i>
            <span>Beranda</span>
        </a>

        <a href="{{ route('catalog') }}" class="{{ $mobileCatalogActive ? 'active' : '' }}">
            <i class="fa fa-shirt"></i>
            <span>Katalog</span>
        </a>

        <a href="{{ route('recommendation.index') }}" class="{{ request()->routeIs('recommendation.*') ? 'active' : '' }}">
            <i class="fa fa-gift"></i>
            <span>Paket</span>
        </a>

        <a href="{{ route('order.track.index') }}" class="{{ request()->routeIs('order.track.*') ? 'active' : '' }}">
            <i class="fa fa-magnifying-glass"></i>
            <span>Pesanan</span>
        </a>

        <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*') || request()->routeIs('checkout.*') ? 'active' : '' }}">
            <i class="fa fa-cart-shopping"></i>
            <span>Keranjang</span>

            @if($mobileCartCount > 0)
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    {{ $mobileCartCount }}
                </span>
            @endif
        </a>
    </nav> --}}

    <button type="button" class="btn btn-brand rounded-circle back-to-top" aria-label="Kembali ke atas">
        <i class="fa fa-arrow-up"></i>
    </button>

    @if(session('success') || session('error'))
        <div class="toast-container position-fixed top-0 end-0 p-3 mt-5">
            <div id="sessionToast" class="toast border-0 shadow-brand" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
                <div class="toast-header {{ session('success') ? 'bg-success text-white' : 'bg-danger text-white' }}">
                    <i class="fa {{ session('success') ? 'fa-circle-check' : 'fa-circle-exclamation' }} me-2"></i>
                    <strong class="me-auto">{{ session('success') ? 'Berhasil' : 'Perhatian' }}</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
                <div class="toast-body bg-white text-dark">
                    {{ session('success') ?? session('error') }}
                </div>
            </div>
        </div>
    @endif

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/customer/lib/easing/easing.min.js') }}"></script>
    <script src="{{ asset('assets/customer/lib/waypoints/waypoints.min.js') }}"></script>
    <script src="{{ asset('assets/customer/lib/lightbox/js/lightbox.min.js') }}"></script>
    <script src="{{ asset('assets/customer/lib/owlcarousel/owl.carousel.min.js') }}"></script>
    <script src="{{ asset('assets/customer/js/main.js') }}"></script>

    @yield('script')
</body>
</html>
