@include('customer.layouts.__header')

<body
    class="customer-site qs-page-{{ str_replace('.', '-', request()->route()?->getName() ?? 'customer') }}"
    data-qs-theme="modern"
>
    <a class="qs-skip-link" href="#main-content">Lewati ke konten utama</a>

    @include('customer.layouts.__navbar')

    <main id="main-content" class="min-vh-content" tabindex="-1">
        @yield('content')
    </main>

    @include('customer.layouts.__footer')

    <button type="button" class="btn btn-brand rounded-circle back-to-top" aria-label="Kembali ke atas">
        <i class="fa fa-arrow-up"></i>
    </button>

    @if(session('success') || session('error') || session('session_expired'))
        <div class="toast-container position-fixed top-0 end-0 p-3 mt-5">
            <div id="sessionToast" class="toast border-0 shadow-brand" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
                <div class="toast-header {{ session('success') ? 'bg-success text-white' : (session('session_expired') ? 'bg-warning text-dark' : 'bg-danger text-white') }}">
                    <i class="fa {{ session('success') ? 'fa-circle-check' : (session('session_expired') ? 'fa-clock' : 'fa-circle-exclamation') }} me-2"></i>
                    <strong class="me-auto">{{ session('success') ? 'Berhasil' : (session('session_expired') ? 'Sesi diperbarui' : 'Perhatian') }}</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
                <div class="toast-body bg-white text-dark">
                    {{ session('success') ?? session('error') ?? session('session_expired') }}
                </div>
            </div>
        </div>
    @endif

    <script defer src="{{ asset('assets/customer/js/main.min.js') }}?v={{ filemtime(public_path('assets/customer/js/main.min.js')) }}"></script>

    @yield('script')
</body>
</html>
