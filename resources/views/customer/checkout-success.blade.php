@extends('customer.layouts.master')

@section('title', 'Pesanan Berhasil - Quin Salon')

@section('content')
@php
    $paymentStatus = $payment->payment_status ?? 'pending';

    $statusLabel = match($paymentStatus) {
        'paid' => 'Pembayaran Berhasil',
        'failed' => 'Pembayaran Gagal',
        'expired' => 'Pembayaran Kedaluwarsa',
        'refunded' => 'Pembayaran Direfund',
        default => 'Menunggu Pembayaran',
    };

    $statusClass = match($paymentStatus) {
        'paid' => 'success',
        'failed', 'expired' => 'danger',
        'refunded' => 'info',
        default => 'warning text-dark',
    };

    $isQrisPending = $payment
        && $payment->method === 'qris'
        && $payment->payment_status === 'pending'
        && filled($payment->snap_token);

    $shouldCheckPaymentStatus = $payment && $payment->payment_status !== 'paid';

    $whatsappService = app(\App\Services\WhatsappMessageService::class);
    $adminWhatsappUrl = $whatsappService->customerAskAdminFromOrder($order);

    $termsSnapshot = app(\App\Services\RentalTermsService::class)->normalizeSnapshot($order->terms_snapshot);
    $acceptedTerms = $termsSnapshot['rules'] ?? [];

    $orderItems = collect($order->orderItems ?? []);
    $orderBundles = collect($order->orderBundles ?? []);
    $bookings = collect($order->rentalBookings ?? []);

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $paymentMethodLabel = strtoupper($payment->method ?? $order->payment_method ?? '-');
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-circle-check me-2"></i>Quin Salon • Pesanan Berhasil
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Pesanan Berhasil Dibuat
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Simpan kode order Anda untuk mengecek status pesanan. Jika memilih QRIS, selesaikan pembayaran pada halaman ini.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#checkout-success-content" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Lihat Detail
                        </a>

                        <a href="{{ route('order.track.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-magnifying-glass me-2"></i>Cek Pesanan
                        </a>

                        @if($adminWhatsappUrl)
                            <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener" class="btn btn-cream rounded-pill px-4 py-3">
                                <i class="fa-brands fa-whatsapp me-2"></i>Chat Admin
                            </a>
                        @endif
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $orderItems->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Item pesanan</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $orderBundles->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Paket</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $bookings->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Booking</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Kode Order
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-3">
                            {{ $order->order_code }}
                        </h3>

                        <button type="button"
                                class="btn btn-brand-outline rounded-pill mb-4"
                                data-copy="{{ $order->order_code }}">
                            <i class="fa fa-copy me-2"></i>Salin Kode
                        </button>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">Total pembayaran</small>
                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($order->grand_total) }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Metode</span>
                            <strong class="text-brand-dark">{{ $paymentMethodLabel }}</strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3">
                            <span class="text-soft">Status</span>
                            <span id="payment-status-badge" class="badge bg-{{ $statusClass }} rounded-pill px-3 py-2">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <small id="payment-status-updated" class="text-soft d-block mt-2">
                            Status terakhir dicek saat halaman dibuka.
                        </small>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="checkout-success-content" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        @if(session('success'))
            <div id="auto-payment-success-alert" class="alert alert-success border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>{{ session('success') }}
            </div>
        @else
            <div id="auto-payment-success-alert" class="alert alert-success border-0 rounded-brand shadow-brand mb-4 d-none qs-reveal">
                <strong>Pembayaran berhasil!</strong>
                Status pembayaran sudah dikonfirmasi. Anda bisa mencetak struk transaksi.
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>{{ session('error') }}
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                @if($isQrisPending)
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        QRIS Midtrans
                                    </span>

                                    <h3 class="fw-bold text-brand-dark mb-2">
                                        Selesaikan Pembayaran QRIS
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Scan QRIS menggunakan aplikasi pembayaran yang mendukung QRIS.
                                    </p>
                                </div>

                                <button type="button" id="reload-qris" class="btn btn-brand-outline rounded-pill px-4 align-self-start">
                                    <i class="fa fa-rotate me-2"></i>Tampilkan Ulang
                                </button>
                            </div>

                            <div id="snap-container" class="snap-box rounded-brand p-2"></div>

                            @if($payment->redirect_url)
                                <div class="text-center mt-3">
                                    <a href="{{ $payment->redirect_url }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-brand-outline rounded-pill px-4">
                                        Buka Halaman Pembayaran Midtrans
                                    </a>
                                </div>
                            @endif

                            <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                                <small class="text-soft">
                                    Status pembayaran akan dicek otomatis. Setelah berhasil, tombol struk akan aktif.
                                </small>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                            <div>
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Informasi Order
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-2">
                                    Detail Pesanan
                                </h3>

                                <p class="text-soft mb-0">
                                    Berikut informasi utama pesanan yang sudah dibuat.
                                </p>
                            </div>

                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                {{ strtoupper(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Nama customer</small>
                                    <strong class="text-brand-dark">{{ $order->user->fullname ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">No. WhatsApp</small>
                                    <strong class="text-brand-dark">{{ $order->user->phone ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Email</small>
                                    <strong class="text-brand-dark">{{ $order->user->email ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Tanggal order</small>
                                    <strong class="text-brand-dark">{{ $order->created_at->format('d-m-Y H:i') }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Kode payment</small>
                                    <strong class="text-brand-dark">{{ $payment->payment_code ?? '-' }}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block">Metode pembayaran</small>
                                    <strong class="text-brand-dark">{{ $paymentMethodLabel }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($orderBundles->count())
                    <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Paket
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Paket yang Dipesan
                            </h3>

                            <div class="vstack gap-3">
                                @foreach($orderBundles as $orderBundle)
                                    <div class="bundle-item-box">
                                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                                            <div>
                                                <h5 class="fw-bold text-brand-dark mb-2">
                                                    {{ $orderBundle->bundle->bundle_name ?? '-' }}
                                                </h5>

                                                <p class="text-soft small mb-3">
                                                    {{ \Illuminate\Support\Str::limit($orderBundle->bundle->description ?? 'Paket Quin Salon.', 110) }}
                                                </p>

                                                <span class="badge bg-white text-brand-dark border rounded-pill px-3 py-2">
                                                    Qty {{ $orderBundle->quantity }}
                                                </span>
                                            </div>

                                            <div class="text-md-end">
                                                <small class="text-soft d-block mb-1">Total</small>
                                                <strong class="fs-5 text-brand">
                                                    {{ $formatPrice($orderBundle->total_price) }}
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if($orderItems->count())
                    <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Item Pesanan
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Item yang Dipesan
                            </h3>

                            <div class="vstack gap-3 qs-stagger">
                                @foreach($orderItems as $orderItem)
                                    @php
                                        $item = $orderItem->item;
                                        $variant = $orderItem->orderItemVariants->first()?->itemVariant;
                                        $itemImage = $item && $item->img
                                            ? asset('img_item_upload/' . $item->img)
                                            : asset('img_item_upload/default.jpg');
                                    @endphp

                                    <div class="card border-cream rounded-brand">
                                        <div class="card-body p-3">
                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-6">
                                                    <div class="d-flex gap-3 align-items-center">
                                                        <div class="rounded-3 overflow-hidden bg-cream-soft flex-shrink-0">
                                                            <img src="{{ $itemImage }}"
                                                                 alt="{{ $item->name ?? 'Item' }}"
                                                                 width="72"
                                                                 height="72"
                                                                 class="object-fit-cover"
                                                                 onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                        </div>

                                                        <div>
                                                            <h6 class="fw-bold text-brand-dark mb-1">
                                                                {{ $item->name ?? '-' }}
                                                            </h6>

                                                            <small class="text-soft d-block">
                                                                {{ $item->category->cat_name ?? '-' }}
                                                            </small>

                                                            @if($variant)
                                                                <small class="text-soft d-block">
                                                                    Varian:
                                                                    {{ $variant->size ?? '-' }}
                                                                    @if($variant->color)
                                                                        / {{ $variant->color }}
                                                                    @endif
                                                                </small>
                                                            @else
                                                                <small class="text-soft d-block">Tanpa varian</small>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-6 col-md-3">
                                                    <small class="text-soft d-block">Qty</small>
                                                    <strong class="text-brand-dark">{{ $orderItem->quantity }}</strong>
                                                </div>

                                                <div class="col-6 col-md-3 text-md-end">
                                                    <small class="text-soft d-block">Total</small>
                                                    <strong class="text-brand">
                                                        {{ $formatPrice($orderItem->total_price) }}
                                                    </strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if($bookings->count())
                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Jadwal Booking
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Informasi Jadwal
                            </h3>

                            <div class="row g-3">
                                @foreach($bookings as $booking)
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Kode booking</small>
                                            <strong class="text-brand-dark">{{ $booking->booking_code }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Status booking</small>
                                            <strong class="text-brand-dark text-capitalize">
                                                {{ str_replace('_', ' ', $booking->booking_status) }}
                                            </strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Tanggal acara</small>
                                            <strong class="text-brand-dark">{{ optional($booking->event_date)->format('d-m-Y') }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Tanggal rias</small>
                                            <strong class="text-brand-dark">{{ optional($booking->makeup_date)->format('d-m-Y') ?? '-' }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Mulai sewa</small>
                                            <strong class="text-brand-dark">{{ optional($booking->rental_start)->format('d-m-Y') }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Selesai sewa</small>
                                            <strong class="text-brand-dark">{{ optional($booking->rental_end)->format('d-m-Y') }}</strong>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="sticky-summary">
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Ringkasan Pembayaran
                            </span>

                            <h4 class="fw-bold text-brand-dark mb-4">
                                Total Pesanan
                            </h4>

                            <div class="bg-cream-soft border-cream rounded-brand p-3 mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-soft">Subtotal</span>
                                    <strong class="text-brand-dark">
                                        {{ $formatPrice($order->subtotal) }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-soft">Pajak</span>
                                    <strong class="text-brand-dark">
                                        {{ $formatPrice($order->tax) }}
                                    </strong>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-brand-dark">Grand Total</strong>
                                    <strong class="fs-4 text-brand">
                                        {{ $formatPrice($order->grand_total) }}
                                    </strong>
                                </div>
                            </div>

                            @if($payment && $payment->method === 'tunai')
                                <div class="alert alert-warning border-0 rounded-brand">
                                    <small>
                                        Pembayaran tunai akan dikonfirmasi oleh admin setelah pembayaran diterima.
                                    </small>
                                </div>
                            @elseif($payment && $payment->method === 'qris')
                                <div class="alert alert-info border-0 rounded-brand">
                                    <small>
                                        Pembayaran QRIS akan diperbarui otomatis setelah transaksi berhasil.
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Aksi
                            </span>

                            <div class="d-grid gap-2">
                                @if($adminWhatsappUrl)
                                    <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill py-3">
                                        <i class="fa-brands fa-whatsapp me-2"></i>Chat Admin
                                    </a>
                                @endif

                                <a id="receipt-button"
                                   href="{{ $receiptUrl }}"
                                   target="_blank"
                                   class="btn btn-brand rounded-pill py-3 {{ ($payment && $payment->payment_status === 'paid') ? '' : 'disabled' }}">
                                    <i class="fa fa-file-invoice me-2"></i>Unduh / Cetak Struk
                                </a>

                                <a href="{{ route('order.track.index') }}" class="btn btn-brand-outline rounded-pill py-3">
                                    <i class="fa fa-magnifying-glass me-2"></i>Cek Status Pesanan
                                </a>

                                <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill py-3">
                                    <i class="fa fa-shirt me-2"></i>Lihat Katalog Lagi
                                </a>
                            </div>

                            @if($payment && $payment->payment_status !== 'paid')
                                <small class="text-soft d-block mt-3">
                                    Tombol struk aktif setelah pembayaran berstatus berhasil/lunas.
                                </small>
                            @endif
                        </div>
                    </div>

                    @if(count($acceptedTerms))
                        <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Aturan Disetujui
                                </span>

                                <div class="accordion" id="acceptedTermsAccordion">
                                    @foreach($acceptedTerms as $index => $term)
                                        <div class="accordion-item border-cream rounded-brand overflow-hidden mb-2">
                                            <h2 class="accordion-header" id="acceptedTermHeading{{ $index }}">
                                                <button class="accordion-button collapsed bg-white fw-bold text-brand-dark small"
                                                        type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#acceptedTermCollapse{{ $index }}"
                                                        aria-expanded="false"
                                                        aria-controls="acceptedTermCollapse{{ $index }}">
                                                    {{ $index + 1 }}. {{ $term['title'] ?? 'Aturan Sewa' }}
                                                </button>
                                            </h2>

                                            <div id="acceptedTermCollapse{{ $index }}"
                                                 class="accordion-collapse collapse"
                                                 aria-labelledby="acceptedTermHeading{{ $index }}"
                                                 data-bs-parent="#acceptedTermsAccordion">
                                                <div class="accordion-body text-soft small">
                                                    {{ $term['description'] ?? '-' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
    @if($isQrisPending)
        <script type="text/javascript" src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if($isQrisPending)
                const snapToken = @json($payment->snap_token);
                const containerId = 'snap-container';
                const reloadButton = document.getElementById('reload-qris');

                function renderQris() {
                    const container = document.getElementById(containerId);

                    if (!container || !window.snap || !snapToken) {
                        return;
                    }

                    container.innerHTML = '';

                    window.snap.embed(snapToken, {
                        embedId: containerId,
                        uiMode: 'qr',

                        onSuccess: function () {
                            checkPaymentStatus();
                        },

                        onPending: function () {},

                        onError: function () {
                            alert('Pembayaran gagal diproses. Silakan tampilkan ulang QRIS.');
                        },

                        onClose: function () {}
                    });
                }

                renderQris();

                if (reloadButton) {
                    reloadButton.addEventListener('click', renderQris);
                }
            @endif

            const shouldCheckPaymentStatus = @json($shouldCheckPaymentStatus);
            const statusUrl = @json(route('checkout.payment.status', $order->order_code));
            const statusBadge = document.getElementById('payment-status-badge');
            const statusUpdated = document.getElementById('payment-status-updated');
            const successAlert = document.getElementById('auto-payment-success-alert');
            const receiptButton = document.getElementById('receipt-button');
            const snapContainer = document.getElementById('snap-container');

            let alreadyPaid = @json($payment && $payment->payment_status === 'paid');
            let statusInterval = null;

            function updatePaymentUI(data) {
                if (!statusBadge) {
                    return;
                }

                statusBadge.className = 'badge bg-' + data.payment_status_class + ' rounded-pill px-3 py-2';
                statusBadge.textContent = data.payment_status_label;

                if (statusUpdated) {
                    statusUpdated.textContent = 'Status terakhir dicek: ' + data.checked_at;
                }

                if (data.is_paid) {
                    if (successAlert) {
                        successAlert.classList.remove('d-none');
                    }

                    if (receiptButton) {
                        receiptButton.classList.remove('disabled');
                        receiptButton.href = data.receipt_url;
                    }

                    if (snapContainer) {
                        snapContainer.innerHTML =
                            '<div class="alert alert-success rounded-brand m-0">' +
                            '<strong>Pembayaran berhasil.</strong><br>' +
                            'Status pembayaran sudah dikonfirmasi oleh sistem/admin.' +
                            '</div>';
                    }

                    alreadyPaid = true;

                    if (statusInterval) {
                        clearInterval(statusInterval);
                    }
                }
            }

            function checkPaymentStatus() {
                if (!shouldCheckPaymentStatus || alreadyPaid) {
                    return;
                }

                fetch(statusUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    cache: 'no-store'
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Gagal mengecek status pembayaran.');
                        }

                        return response.json();
                    })
                    .then(updatePaymentUI)
                    .catch(function () {});
            }

            window.checkPaymentStatus = checkPaymentStatus;

            if (shouldCheckPaymentStatus && !alreadyPaid) {
                checkPaymentStatus();
                statusInterval = setInterval(checkPaymentStatus, 5000);
            }
        });
    </script>
@endsection
