@include('admin.layouts.__header')

<body>
    <script src="{{ asset('assets/admin/static/js/initTheme.js') }}"></script>

    <div id="app">
        @include('admin.layouts.__sidebar')

        <div id="main">
            <header class="mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="#" class="burger-btn d-block d-xl-none text-decoration-none">
                        <i class="bi bi-justify fs-3"></i>
                    </a>

                    <div class="ms-auto d-flex align-items-center gap-2">
                        @hasSection('title')
                            <span class="badge bg-light text-dark border px-3 py-2">
                                @yield('title')
                            </span>
                        @endif
                    </div>
                </div>
            </header>

            <main>
                @if(session('session_expired'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-clock-history me-1"></i>
                        {{ session('session_expired') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @yield('content')
            </main>

            @include('admin.layouts.__footer')
        </div>
    </div>

    <script src="{{ asset('assets/admin/static/js/components/dark.js') }}"></script>
    <script src="{{ asset('assets/admin/extensions/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('assets/admin/compiled/js/app.js') }}"></script>

    @yield('script')
</body>
</html>
