@include('admin.layouts.__header')

<body>
    <script src="{{ asset('assets/admin/static/js/initTheme.js') }}"></script>

    @php
        $adminDisplayName = Auth::user()->fullname ?: Auth::user()->username ?: 'Administrator';
    @endphp

    <div id="app">
        @include('admin.layouts.__sidebar')

        <div id="main">
            <header class="admin-topbar mb-3">
                <div class="admin-topbar-start">
                    <a href="#" class="burger-btn d-block d-xl-none text-decoration-none" aria-label="Buka navigasi">
                        <i class="bi bi-list fs-4" aria-hidden="true"></i>
                    </a>

                    <div class="admin-topbar-context">
                        <span class="admin-topbar-overline">Quin Salon &nbsp;&middot;&nbsp; Panel Admin</span>
                    </div>
                </div>

                <div class="admin-topbar-user" aria-label="Akun administrator">
                    <span class="admin-topbar-avatar" aria-hidden="true">{{ strtoupper(substr($adminDisplayName, 0, 1)) }}</span>
                    <span class="admin-topbar-user-copy">
                        <span class="admin-topbar-user-name">{{ $adminDisplayName }}</span>
                        <span class="admin-topbar-user-role">{{ Auth::user()->role->role_name ?? 'Admin' }}</span>
                    </span>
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
