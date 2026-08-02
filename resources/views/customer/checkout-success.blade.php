@extends('customer.layouts.master')

@section('title', 'Pesanan Berhasil - Quin Salon')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | Data utama
    |--------------------------------------------------------------------------
    */

    $paymentData = $payment ?? null;

    $orderCode = (string) (
        $order->order_code
        ?? ''
    );

    $paymentStatus = (string) (
        $paymentData->payment_status
        ?? 'pending'
    );

    $paymentLabels = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Pembayaran Berhasil',
        'failed' => 'Pembayaran Gagal',
        'expired' => 'Pembayaran Kedaluwarsa',
        'refunded' => 'Pembayaran Direfund',
    ];

    $paymentBadges = [
        'pending' => 'warning text-dark',
        'paid' => 'success',
        'failed' => 'danger',
        'expired' => 'danger',
        'refunded' => 'info',
    ];

    $paymentLabel = $paymentLabels[$paymentStatus]
        ?? 'Menunggu Pembayaran';

    $paymentBadge = $paymentBadges[$paymentStatus]
        ?? 'warning text-dark';

    $paymentMethodLabel = strtoupper(
        (string) (
            $paymentData->method
            ?? $order->payment_method
            ?? '-'
        )
    );

    $orderStatusLabel = strtoupper(
        str_replace(
            '_',
            ' ',
            (string) (
                $order->status
                ?? 'pending'
            )
        )
    );

    /*
    |--------------------------------------------------------------------------
    | Data customer yang disamarkan
    |--------------------------------------------------------------------------
    */

    $customer = $order->user ?? null;

    $customerName = (string) (
        $customer->fullname
        ?? '-'
    );

    $customerPhone = (string) (
        $customer->phone
        ?? '-'
    );

    $customerEmail = (string) (
        $customer->email
        ?? '-'
    );

    $maskName = function ($name) {
        $name = trim((string) $name);

        if ($name === '' || $name === '-') {
            return '-';
        }

        $parts = preg_split(
            '/\s+/',
            $name
        );

        return collect($parts)
            ->filter()
            ->map(function ($part) {
                $firstCharacter = mb_substr(
                    $part,
                    0,
                    1
                );

                $starCount = max(
                    3,
                    min(
                        6,
                        mb_strlen($part) - 1
                    )
                );

                return mb_strtoupper(
                    $firstCharacter
                ) . str_repeat(
                    '*',
                    $starCount
                );
            })
            ->implode(' ');
    };

    $maskPhone = function ($phone) {
        $digits = preg_replace(
            '/\D+/',
            '',
            (string) $phone
        );

        $length = strlen($digits);

        if ($length === 0) {
            return '-';
        }

        if ($length <= 6) {
            return substr($digits, 0, 2)
                . '***'
                . substr($digits, -2);
        }

        $first = substr(
            $digits,
            0,
            4
        );

        $last = substr(
            $digits,
            -3
        );

        $middleLength = max(
            4,
            $length - 7
        );

        return $first
            . str_repeat('*', $middleLength)
            . $last;
    };

    $maskedCustomerName = $maskName(
        $customerName
    );

    $maskedCustomerPhone = $maskPhone(
        $customerPhone
    );

    /*
    |--------------------------------------------------------------------------
    | Relasi order
    |--------------------------------------------------------------------------
    */

    $orderItems = collect(
        $order->orderItems
        ?? []
    );

    $orderBundles = collect(
        $order->orderBundles
        ?? []
    );

    $bookings = collect(
        $order->rentalBookings
        ?? []
    );

    /*
    |--------------------------------------------------------------------------
    | QRIS
    |--------------------------------------------------------------------------
    */

    $isQrisPending =
        $paymentData
        && $paymentData->method === 'qris'
        && $paymentStatus === 'pending'
        && filled($paymentData->snap_token);

    $shouldCheckPaymentStatus =
        $paymentData
        && $paymentData->method === 'qris'
        && $paymentStatus === 'pending';

    $isMidtransSandbox = ! (bool) config('midtrans.is_production');

    /*
    |--------------------------------------------------------------------------
    | URL
    |--------------------------------------------------------------------------
    */

    $trackingUrl = route(
        'order.track.index',
        [
            'order_code' => $orderCode,
        ]
    );

    $receiptUrlValue =
        $receiptUrl
        ?? '#';

    $receiptAvailable =
        $paymentStatus === 'paid'
        && filled($receiptUrlValue)
        && $receiptUrlValue !== '#';

    /*
    |--------------------------------------------------------------------------
    | WhatsApp admin
    |--------------------------------------------------------------------------
    */

    $adminWhatsappUrl = null;

    try {
        $adminWhatsappUrl = app(
            \App\Services\WhatsappMessageService::class
        )->customerAskAdminFromOrder($order);
    } catch (\Throwable $th) {
        $adminWhatsappUrl = null;
    }

    /*
    |--------------------------------------------------------------------------
    | Aturan sewa
    |--------------------------------------------------------------------------
    */

    try {
        $termsSnapshot = app(
            \App\Services\RentalTermsService::class
        )->normalizeSnapshot(
            $order->terms_snapshot
            ?? null
        );

        $acceptedTerms = collect(
            $termsSnapshot['rules']
            ?? []
        );
    } catch (\Throwable $th) {
        $acceptedTerms = collect();
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    $formatPrice = function ($value) {
        return 'Rp' . number_format(
            (float) ($value ?? 0),
            0,
            ',',
            '.'
        );
    };

    $formatDate = function (
        $date,
        $format = 'd-m-Y'
    ) {
        if (!$date) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse(
                $date
            )->format($format);
        } catch (\Throwable $th) {
            return '-';
        }
    };

    $orderCreatedAt = $formatDate(
        $order->created_at ?? null,
        'd-m-Y H:i'
    );
@endphp

{{-- HERO --}}
<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-circle-check me-2"></i>
                        Pesanan Berhasil
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Pesanan Berhasil Dibuat
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Simpan kode order untuk mengecek status pesanan.
                        Sistem juga menyimpan pesanan ini pada browser
                        yang sedang digunakan.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        <a
                            href="#checkout-success-content"
                            class="btn btn-brand rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-arrow-down me-2"></i>
                            Lihat Detail
                        </a>

                        <a
                            href="{{ $trackingUrl }}"
                            class="btn btn-cream rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-magnifying-glass me-2"></i>
                            Cek Status
                        </a>

                        @if($adminWhatsappUrl)
                            <a
                                href="{{ $adminWhatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-ghost-light rounded-pill px-4 py-3"
                            >
                                <i class="fa-brands fa-whatsapp me-2"></i>
                                Chat Admin
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- KODE ORDER --}}
            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2">
                                Kode Order
                            </span>

                            <span
                                id="payment-status-badge"
                                class="badge bg-{{ $paymentBadge }} rounded-pill px-3 py-2"
                            >
                                {{ $paymentLabel }}
                            </span>
                        </div>

                        <div class="bg-cream-soft border-cream rounded-brand p-4 text-center mb-3">
                            <small class="text-soft d-block mb-2">
                                Simpan kode berikut
                            </small>

                            <div
                                class="h3 fw-bold text-brand-dark text-break mb-0"
                                style="letter-spacing: 1px;"
                            >
                                {{ $orderCode }}
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-brand rounded-pill w-100 py-3 mb-3"
                            data-copy-order="{{ $orderCode }}"
                        >
                            <i class="fa fa-copy me-2"></i>

                            <span class="copy-order-label">
                                Salin Kode Order
                            </span>
                        </button>

                        <div class="alert alert-warning rounded-brand mb-3">
                            <div class="d-flex gap-2">
                                <i class="fa fa-bookmark mt-1"></i>

                                <small>
                                    Kode ini diperlukan saat membuka
                                    menu <strong>Cek Pesanan</strong>.
                                    Salin kode atau ambil tangkapan layar
                                    sebagai cadangan.
                                </small>
                            </div>
                        </div>

                        <div class="bg-white border rounded-brand p-3 mb-3">
                            <small class="text-soft d-block mb-2">
                                Identitas pesanan
                            </small>

                            <div class="d-flex justify-content-between gap-3 mb-2">
                                <span class="text-soft">
                                    Nama
                                </span>

                                <strong class="text-brand-dark text-end">
                                    {{ $maskedCustomerName }}
                                </strong>
                            </div>

                            <div class="d-flex justify-content-between gap-3 mb-2">
                                <span class="text-soft">
                                    WhatsApp
                                </span>

                                <strong class="text-brand-dark text-end">
                                    {{ $maskedCustomerPhone }}
                                </strong>
                            </div>

                            <div class="d-flex justify-content-between gap-3">
                                <span class="text-soft">
                                    Tanggal
                                </span>

                                <strong class="text-brand-dark text-end">
                                    {{ $orderCreatedAt }}
                                </strong>
                            </div>
                        </div>

                        <small
                            id="browser-save-status"
                            class="text-soft d-block text-center"
                        >
                            <i class="fa fa-spinner fa-spin me-1"></i>
                            Menyimpan riwayat pesanan di browser...
                        </small>

                        <small
                            id="payment-status-updated"
                            class="text-soft d-block text-center mt-2"
                        >
                            Status terakhir dicek saat halaman dibuka.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- KONTEN --}}
<section
    id="checkout-success-content"
    class="container-fluid py-5 section-cream"
>
    <div class="container py-lg-4">
        @if(session('success'))
            <div
                id="auto-payment-success-alert"
                class="alert alert-success border-0 rounded-brand shadow-brand mb-4 qs-reveal"
            >
                <i class="fa fa-circle-check me-2"></i>
                {{ session('success') }}
            </div>
        @else
            <div
                id="auto-payment-success-alert"
                class="alert alert-success border-0 rounded-brand shadow-brand mb-4 d-none qs-reveal"
            >
                <i class="fa fa-circle-check me-2"></i>

                <strong>Pembayaran berhasil.</strong>
                Status pembayaran telah dikonfirmasi.
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>
                {{ session('error') }}
            </div>
        @endif

        <div class="alert alert-info border-0 rounded-brand shadow-brand mb-4 qs-reveal">
            <div class="d-flex gap-3">
                <i class="fa fa-circle-info fs-4 mt-1"></i>

                <div>
                    <strong>
                        Pesanan disimpan pada perangkat ini
                    </strong>

                    <div class="small mt-1">
                        Jika Anda menekan Home atau membuka halaman lain,
                        buka kembali menu <strong>Cek Pesanan</strong>.
                        Pesanan ini akan muncul dengan nama
                        <strong>{{ $maskedCustomerName }}</strong>,
                        WhatsApp
                        <strong>{{ $maskedCustomerPhone }}</strong>,
                        tanggal
                        <strong>{{ $orderCreatedAt }}</strong>,
                        dan total
                        <strong>{{ $formatPrice($order->grand_total ?? 0) }}</strong>.
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                {{-- QRIS --}}
                @if($isQrisPending)
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        QRIS Midtrans
                                    </span>

                                    <h3 class="fw-bold text-brand-dark mb-2">
                                        Selesaikan Pembayaran
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Pindai QRIS menggunakan aplikasi
                                        pembayaran yang mendukung QRIS.
                                    </p>
                                </div>

                                <div class="d-flex flex-wrap gap-2 align-self-start">
                                    <button
                                        type="button"
                                        id="verify-payment-status"
                                        class="btn btn-brand rounded-pill px-4"
                                    >
                                        <i class="fa fa-arrows-rotate me-2"></i>
                                        Periksa Status
                                    </button>

                                    <button
                                        type="button"
                                        id="reload-qris"
                                        class="btn btn-brand-outline rounded-pill px-4"
                                    >
                                        <i class="fa fa-rotate me-2"></i>
                                        Tampilkan Ulang
                                    </button>
                                </div>
                            </div>

                            @if($isMidtransSandbox)
                                <div class="alert alert-info border-0 rounded-brand mb-4" role="note">
                                    <div class="d-flex gap-3">
                                        <i class="fa fa-flask mt-1" aria-hidden="true"></i>
                                        <div>
                                            <strong class="d-block mb-2">Cara menguji QRIS Sandbox</strong>
                                            <ol class="small mb-2 ps-3">
                                                <li>Pilih <strong>QRIS</strong> pada halaman Midtrans di bawah.</li>
                                                <li>Salin <strong>alamat gambar QR</strong>, bukan URL halaman checkout.</li>
                                                <li>
                                                    Tempel alamat tersebut pada
                                                    <a
                                                        href="https://simulator.sandbox.midtrans.com/openapi/qris/index"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="alert-link"
                                                    >QRIS Simulator resmi Midtrans</a>,
                                                    kemudian pilih <strong>Scan QR</strong> dan selesaikan pembayaran.
                                                </li>
                                                <li>Kembali ke halaman ini lalu tekan <strong>Periksa Status</strong>.</li>
                                            </ol>
                                            <small>Jangan membayar QR sandbox menggunakan aplikasi atau saldo sungguhan.</small>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div
                                id="snap-container"
                                class="snap-box rounded-brand p-2"
                            >
                                <div class="text-center text-soft py-5" id="snap-loading">
                                    <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                    Menyiapkan halaman pembayaran QRIS...
                                </div>
                            </div>

                            <div
                                id="snap-error"
                                class="alert alert-warning rounded-brand mt-3 mb-0 d-none"
                                role="alert"
                            >
                                <strong>QRIS belum dapat ditampilkan.</strong>
                                <span id="snap-error-message">
                                    Muat ulang QRIS atau buka halaman pembayaran Midtrans.
                                </span>
                            </div>

                            @if(!empty($paymentData->redirect_url))
                                <div class="text-center mt-3">
                                    <a
                                        href="{{ $paymentData->redirect_url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-brand-outline rounded-pill px-4"
                                    >
                                        Buka Pembayaran Midtrans
                                    </a>
                                </div>
                            @endif

                            <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0">
                                <small class="text-soft">
                                    Status pembayaran diperiksa otomatis.
                                    Tombol struk aktif setelah pembayaran berhasil.
                                </small>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- INFORMASI ORDER --}}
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
                            </div>

                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                {{ $orderStatusLabel }}
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Kode order
                                    </small>

                                    <strong class="text-brand-dark text-break">
                                        {{ $orderCode }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Tanggal order
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $orderCreatedAt }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Nama customer
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $customerName }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Nomor WhatsApp
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $customerPhone }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Email
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $customerEmail }}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                    <small class="text-soft d-block mb-1">
                                        Metode pembayaran
                                    </small>

                                    <strong class="text-brand-dark">
                                        {{ $paymentMethodLabel }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PAKET --}}
                @if($orderBundles->isNotEmpty())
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
                                    <div class="bg-cream-soft border-cream rounded-brand p-3">
                                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                                            <div>
                                                <h6 class="fw-bold text-brand-dark mb-1">
                                                    {{ $orderBundle->bundle->bundle_name
                                                        ?? 'Paket Quin Salon' }}
                                                </h6>

                                                <small class="text-soft">
                                                    Qty
                                                    {{ $orderBundle->quantity ?? 1 }}
                                                </small>
                                            </div>

                                            <strong class="text-brand">
                                                {{ $formatPrice(
                                                    $orderBundle->total_price
                                                    ?? 0
                                                ) }}
                                            </strong>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ITEM --}}
                @if($orderItems->isNotEmpty())
                    <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Item Pesanan
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Item yang Dipesan
                            </h3>

                            <div class="vstack gap-3">
                                @foreach($orderItems as $orderItem)
                                    @php
                                        $item = $orderItem->item ?? null;

                                        $variantRelation = collect(
                                            $orderItem->orderItemVariants
                                            ?? []
                                        )->first();

                                        $variant = $variantRelation
                                            ? ($variantRelation->itemVariant ?? null)
                                            : null;

                                        $itemImage = (
                                            $item
                                            && !empty($item->img)
                                        )
                                            ? asset(
                                                'img_item_upload/'
                                                . $item->img
                                            )
                                            : asset(
                                                'img_item_upload/default.jpg'
                                            );
                                    @endphp

                                    <div class="bg-cream-soft border-cream rounded-brand p-3">
                                        <div class="row g-3 align-items-center">
                                            <div class="col-md-7">
                                                <div class="d-flex gap-3 align-items-center">
                                                    <img
                                                        src="{{ $itemImage }}"
                                                        alt="{{ $item->name ?? 'Item Pesanan' }}"
                                                        width="64"
                                                        height="64"
                                                        class="object-fit-cover rounded-3"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';"
                                                    >

                                                    <div>
                                                        <h6 class="fw-bold text-brand-dark mb-1">
                                                            {{ $item->name
                                                                ?? 'Item Pesanan' }}
                                                        </h6>

                                                        <small class="text-soft d-block">
                                                            Qty
                                                            {{ $orderItem->quantity ?? 1 }}
                                                        </small>

                                                        @if($variant)
                                                            <small class="text-soft d-block">
                                                                Varian:
                                                                {{ $variant->size ?? '-' }}

                                                                @if(!empty($variant->color))
                                                                    /
                                                                    {{ $variant->color }}
                                                                @endif
                                                            </small>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-5 text-md-end">
                                                <small class="text-soft d-block">
                                                    Total
                                                </small>

                                                <strong class="text-brand">
                                                    {{ $formatPrice(
                                                        $orderItem->total_price
                                                        ?? 0
                                                    ) }}
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                {{-- BOOKING --}}
                @if($bookings->isNotEmpty())
                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Jadwal Booking
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Informasi Jadwal
                            </h3>

                            @foreach($bookings as $bookingIndex => $booking)
                                @if($bookingIndex > 0)
                                    <hr class="my-4">
                                @endif

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">
                                                Kode booking
                                            </small>

                                            <strong class="text-brand-dark">
                                                {{ $booking->booking_code ?? '-' }}
                                            </strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">
                                                Status
                                            </small>

                                            <strong class="text-brand-dark text-capitalize">
                                                {{ str_replace(
                                                    '_',
                                                    ' ',
                                                    (string) (
                                                        $booking->booking_status
                                                        ?? '-'
                                                    )
                                                ) }}
                                            </strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">
                                                Tanggal acara
                                            </small>

                                            <strong class="text-brand-dark">
                                                {{ $formatDate(
                                                    $booking->event_date ?? null
                                                ) }}
                                            </strong>
                                        </div>
                                    </div>

                                    @if($order->serviceAppointments->isEmpty() && $booking->makeup_date)
                                        <div class="col-md-6">
                                            <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                                <small class="text-soft d-block">Tanggal rias (data lama)</small>
                                                <strong class="text-brand-dark">
                                                    {{ $formatDate($booking->makeup_date) }}
                                                </strong>
                                            </div>
                                        </div>
                                    @endif

                                    @if($booking->rental_start || $booking->rental_end)
                                        <div class="col-md-6">
                                            <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                                <small class="text-soft d-block">Mulai sewa barang</small>
                                                <strong class="text-brand-dark">
                                                    {{ $formatDate($booking->rental_start) }}
                                                </strong>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                                <small class="text-soft d-block">Selesai sewa barang</small>
                                                <strong class="text-brand-dark">
                                                    {{ $formatDate($booking->rental_end) }}
                                                </strong>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($order->serviceAppointments->isNotEmpty())
                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Jadwal Jasa Rias
                            </span>
                            <h3 class="fw-bold text-brand-dark mb-4">Detail Appointment</h3>

                            <div class="vstack gap-3">
                                @foreach($order->serviceAppointments as $appointment)
                                    <div class="bg-cream-soft border-cream rounded-brand p-3">
                                        <div class="d-flex justify-content-between gap-3 mb-2">
                                            <strong class="text-brand-dark">
                                                {{ $appointment->item->name ?? 'Jasa Rias' }}
                                            </strong>
                                            <span class="badge bg-info rounded-pill">
                                                {{ ucwords(str_replace('_', ' ', $appointment->appointment_status)) }}
                                            </span>
                                        </div>
                                        <div class="text-soft small">
                                            <div>
                                                {{ $formatDate($appointment->starts_at, 'd-m-Y H:i') }}
                                                - {{ $formatDate($appointment->ends_at, 'H:i') }} WIB
                                            </div>
                                            <div>
                                                {{ $appointment->people_count }} orang ·
                                                {{ \App\Support\MakeupServiceOptions::locationLabel($appointment->location_type) }}
                                            </div>
                                            @if($appointment->location_address)
                                                <div>{{ $appointment->location_address }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- SIDEBAR --}}
            <div class="col-lg-4">
                <div class="sticky-summary">
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Ringkasan Pembayaran
                            </span>

                            <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                                <small class="text-white-muted d-block mb-1">
                                    Total pembayaran
                                </small>

                                <div class="display-6 fw-bold mb-0">
                                    {{ $formatPrice(
                                        $order->grand_total
                                        ?? 0
                                    ) }}
                                </div>
                            </div>

                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    Subtotal
                                </span>

                                <strong class="text-brand-dark">
                                    {{ $formatPrice(
                                        $order->subtotal
                                        ?? 0
                                    ) }}
                                </strong>
                            </div>

                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    Pajak
                                </span>

                                <strong class="text-brand-dark">
                                    {{ $formatPrice(
                                        $order->tax
                                        ?? 0
                                    ) }}
                                </strong>
                            </div>

                            <div class="d-flex justify-content-between gap-3 py-3">
                                <span class="text-soft">
                                    Status
                                </span>

                                <span class="badge bg-{{ $paymentBadge }} rounded-pill">
                                    {{ $paymentLabel }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Tindakan
                            </span>

                            <div class="d-grid gap-2">
                                <a
                                    href="{{ $trackingUrl }}"
                                    class="btn btn-brand rounded-pill py-3"
                                >
                                    <i class="fa fa-magnifying-glass me-2"></i>
                                    Cek Status Pesanan
                                </a>

                                <a
                                    id="receipt-button"
                                    href="{{ $receiptUrlValue }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-brand-outline rounded-pill py-3 {{ $receiptAvailable ? '' : 'disabled' }}"
                                    aria-disabled="{{ $receiptAvailable ? 'false' : 'true' }}"
                                >
                                    <i class="fa fa-file-invoice me-2"></i>
                                    Unduh / Cetak Struk
                                </a>

                                @if($adminWhatsappUrl)
                                    <a
                                        href="{{ $adminWhatsappUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-success rounded-pill py-3"
                                    >
                                        <i class="fa-brands fa-whatsapp me-2"></i>
                                        Chat Admin
                                    </a>
                                @endif

                                <a
                                    href="{{ url('/') }}"
                                    class="btn btn-brand-outline rounded-pill py-3"
                                >
                                    <i class="fa fa-house me-2"></i>
                                    Kembali ke Beranda
                                </a>
                            </div>

                            @if(!$receiptAvailable)
                                <small class="text-soft d-block mt-3">
                                    Tombol struk aktif setelah pembayaran
                                    berhasil atau lunas.
                                </small>
                            @endif
                        </div>
                    </div>

                    @if($acceptedTerms->isNotEmpty())
                        <div class="card border-0 rounded-brand shadow-brand mt-4 qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Aturan Disetujui
                                </span>

                                <div
                                    class="accordion"
                                    id="acceptedTermsAccordion"
                                >
                                    @foreach($acceptedTerms as $index => $term)
                                        <div class="accordion-item border-cream rounded-brand overflow-hidden mb-2">
                                            <h2
                                                class="accordion-header"
                                                id="acceptedTermHeading{{ $index }}"
                                            >
                                                <button
                                                    class="accordion-button collapsed bg-white fw-bold text-brand-dark small"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#acceptedTermCollapse{{ $index }}"
                                                    aria-expanded="false"
                                                    aria-controls="acceptedTermCollapse{{ $index }}"
                                                >
                                                    {{ $index + 1 }}.
                                                    {{ $term['title']
                                                        ?? 'Aturan Sewa' }}
                                                </button>
                                            </h2>

                                            <div
                                                id="acceptedTermCollapse{{ $index }}"
                                                class="accordion-collapse collapse"
                                                aria-labelledby="acceptedTermHeading{{ $index }}"
                                                data-bs-parent="#acceptedTermsAccordion"
                                            >
                                                <div class="accordion-body text-soft small">
                                                    {{ $term['description']
                                                        ?? '-' }}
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
        <script
            type="text/javascript"
            src="{{ $snapJsUrl }}"
            data-client-key="{{ $midtransClientKey }}"
        ></script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            /*
            |--------------------------------------------------------------------------
            | Data pesanan untuk disimpan di browser
            |--------------------------------------------------------------------------
            */

            const currentOrder = {
                order_code: @json($orderCode),
                masked_name: @json($maskedCustomerName),
                masked_phone: @json($maskedCustomerPhone),
                created_at: @json($orderCreatedAt),
                grand_total: @json((float) ($order->grand_total ?? 0)),
                grand_total_formatted: @json(
                    $formatPrice(
                        $order->grand_total
                        ?? 0
                    )
                ),
                payment_status: @json($paymentStatus),
                payment_status_label: @json($paymentLabel),
                order_status: @json(
                    (string) (
                        $order->status
                        ?? 'pending'
                    )
                ),
                tracking_url: @json($trackingUrl)
            };

            const recentOrdersKey =
                'quin_salon_recent_orders';

            const lastOrderKey =
                'quin_salon_last_order_code';

            const browserSaveStatus =
                document.getElementById(
                    'browser-save-status'
                );

            /*
            |--------------------------------------------------------------------------
            | Simpan maksimal lima order terakhir
            |--------------------------------------------------------------------------
            */

            function saveOrderHistory() {
                if (!currentOrder.order_code) {
                    return;
                }

                try {
                    let recentOrders = [];

                    const storedOrders =
                        localStorage.getItem(
                            recentOrdersKey
                        );

                    if (storedOrders) {
                        const parsedOrders =
                            JSON.parse(storedOrders);

                        if (Array.isArray(parsedOrders)) {
                            recentOrders =
                                parsedOrders;
                        }
                    }

                    recentOrders = recentOrders.filter(
                        function (order) {
                            return order.order_code
                                !== currentOrder.order_code;
                        }
                    );

                    recentOrders.unshift(
                        currentOrder
                    );

                    recentOrders = recentOrders.slice(
                        0,
                        5
                    );

                    localStorage.setItem(
                        recentOrdersKey,
                        JSON.stringify(recentOrders)
                    );

                    localStorage.setItem(
                        lastOrderKey,
                        currentOrder.order_code
                    );

                    const cookieLifetime =
                        60 * 60 * 24 * 180;

                    document.cookie =
                        'quin_salon_last_order_code='
                        + encodeURIComponent(
                            currentOrder.order_code
                        )
                        + '; path=/'
                        + '; max-age='
                        + cookieLifetime
                        + '; SameSite=Lax';

                    if (browserSaveStatus) {
                        browserSaveStatus.className =
                            'text-success d-block text-center';

                        browserSaveStatus.innerHTML =
                            '<i class="fa fa-circle-check me-1"></i>'
                            + 'Pesanan tersimpan pada browser ini.';
                    }
                } catch (error) {
                    if (browserSaveStatus) {
                        browserSaveStatus.className =
                            'text-warning d-block text-center';

                        browserSaveStatus.innerHTML =
                            '<i class="fa fa-triangle-exclamation me-1"></i>'
                            + 'Salin kode order secara manual.';
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Salin kode order
            |--------------------------------------------------------------------------
            */

            function fallbackCopy(text) {
                const textarea =
                    document.createElement(
                        'textarea'
                    );

                textarea.value = text;
                textarea.setAttribute(
                    'readonly',
                    ''
                );

                textarea.style.position =
                    'fixed';

                textarea.style.opacity =
                    '0';

                document.body.appendChild(
                    textarea
                );

                textarea.select();

                let copied = false;

                try {
                    copied = document.execCommand(
                        'copy'
                    );
                } catch (error) {
                    copied = false;
                }

                document.body.removeChild(
                    textarea
                );

                return copied;
            }

            function showCopied(button) {
                const label =
                    button.querySelector(
                        '.copy-order-label'
                    );

                const originalText = label
                    ? label.textContent
                    : '';

                button.classList.remove(
                    'btn-brand'
                );

                button.classList.add(
                    'btn-success'
                );

                if (label) {
                    label.textContent =
                        'Kode Berhasil Disalin';
                }

                window.setTimeout(
                    function () {
                        button.classList.remove(
                            'btn-success'
                        );

                        button.classList.add(
                            'btn-brand'
                        );

                        if (label) {
                            label.textContent =
                                originalText;
                        }
                    },
                    2000
                );
            }

            document
                .querySelectorAll(
                    '[data-copy-order]'
                )
                .forEach(function (button) {
                    button.addEventListener(
                        'click',
                        function () {
                            const code =
                                button.getAttribute(
                                    'data-copy-order'
                                );

                            if (!code) {
                                return;
                            }

                            if (
                                navigator.clipboard
                                && window.isSecureContext
                            ) {
                                navigator.clipboard
                                    .writeText(code)
                                    .then(function () {
                                        showCopied(button);
                                    })
                                    .catch(function () {
                                        if (
                                            fallbackCopy(code)
                                        ) {
                                            showCopied(button);
                                        }
                                    });

                                return;
                            }

                            if (fallbackCopy(code)) {
                                showCopied(button);
                            }
                        }
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Perbarui status di localStorage
            |--------------------------------------------------------------------------
            */

            function updateStoredOrderStatus(data) {
                try {
                    const storedOrders =
                        localStorage.getItem(
                            recentOrdersKey
                        );

                    if (!storedOrders) {
                        return;
                    }

                    const recentOrders =
                        JSON.parse(storedOrders);

                    if (!Array.isArray(recentOrders)) {
                        return;
                    }

                    const updatedOrders =
                        recentOrders.map(
                            function (order) {
                                if (
                                    order.order_code
                                    !== currentOrder.order_code
                                ) {
                                    return order;
                                }

                                return {
                                    ...order,
                                    payment_status:
                                        data.payment_status
                                        || order.payment_status,

                                    payment_status_label:
                                        data.payment_status_label
                                        || order.payment_status_label
                                };
                            }
                        );

                    localStorage.setItem(
                        recentOrdersKey,
                        JSON.stringify(updatedOrders)
                    );
                } catch (error) {
                    /*
                     * Tidak menghentikan halaman.
                     */
                }
            }

            /*
            |--------------------------------------------------------------------------
            | QRIS
            |--------------------------------------------------------------------------
            */

            const verifyStatusButton =
                document.getElementById(
                    'verify-payment-status'
                );

            @if($isQrisPending)
                const snapToken =
                    @json($paymentData->snap_token);

                const reloadButton =
                    document.getElementById(
                        'reload-qris'
                    );

                const snapError =
                    document.getElementById(
                        'snap-error'
                    );

                const snapErrorMessage =
                    document.getElementById(
                        'snap-error-message'
                    );

                function showSnapError(message) {
                    const container =
                        document.getElementById(
                            'snap-container'
                        );

                    if (container) {
                        container.innerHTML =
                            '<div class="text-center text-soft py-5">'
                            + '<i class="fa fa-triangle-exclamation fa-2x mb-3 d-block"></i>'
                            + 'Pembayaran tertanam tidak dapat dimuat.'
                            + '</div>';
                    }

                    if (snapError) {
                        snapError.classList.remove('d-none');
                    }

                    if (snapErrorMessage && message) {
                        snapErrorMessage.textContent = message;
                    }
                }

                function midtransErrorMessage(result) {
                    const statusMessage =
                        result
                        && typeof result.status_message === 'string'
                            ? result.status_message.trim()
                            : '';

                    return statusMessage
                        ? 'Midtrans menolak proses pembayaran: '
                            + statusMessage
                            + '. Gunakan QR baru jika transaksi sudah kedaluwarsa.'
                        : 'Midtrans menolak proses pembayaran. Gunakan QR baru jika transaksi sudah kedaluwarsa, lalu coba kembali.';
                }

                function renderQris() {
                    const container =
                        document.getElementById(
                            'snap-container'
                        );

                    if (!container || !snapToken) {
                        return;
                    }

                    if (!window.snap) {
                        showSnapError(
                            'Koneksi ke Midtrans gagal. Muat ulang QRIS atau gunakan tombol pembayaran Midtrans di bawah.'
                        );

                        return;
                    }

                    if (snapError) {
                        snapError.classList.add('d-none');
                    }

                    container.innerHTML =
                        '<div class="text-center text-soft py-5">'
                        + '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                        + 'Memuat metode pembayaran...'
                        + '</div>';

                    try {
                        window.snap.embed(
                            snapToken,
                            {
                                embedId:
                                    'snap-container',

                                onSuccess:
                                    function () {
                                        checkPaymentStatus();
                                    },

                                onPending:
                                    function () {
                                        checkPaymentStatus();
                                    },

                                onError:
                                    function (result) {
                                        checkPaymentStatus();

                                        showSnapError(
                                            midtransErrorMessage(result)
                                        );
                                    },

                                onClose:
                                    function () {}
                            }
                        );
                    } catch (error) {
                        showSnapError(
                            'Komponen pembayaran tidak dapat dibuka. Muat ulang QRIS atau gunakan tombol pembayaran Midtrans.'
                        );
                    }
                }

                renderQris();

                if (reloadButton) {
                    reloadButton.addEventListener(
                        'click',
                        renderQris
                    );
                }

                if (verifyStatusButton) {
                    verifyStatusButton.addEventListener(
                        'click',
                        function () {
                            checkPaymentStatus(true);
                        }
                    );
                }
            @endif

            /*
            |--------------------------------------------------------------------------
            | Polling pembayaran
            |--------------------------------------------------------------------------
            */

            const shouldCheckPaymentStatus =
                @json($shouldCheckPaymentStatus);

            const statusUrl =
                @json(
                    route(
                        'checkout.payment.status',
                        $orderCode
                    )
                );

            const statusBadge =
                document.getElementById(
                    'payment-status-badge'
                );

            const statusUpdated =
                document.getElementById(
                    'payment-status-updated'
                );

            const successAlert =
                document.getElementById(
                    'auto-payment-success-alert'
                );

            const receiptButton =
                document.getElementById(
                    'receipt-button'
                );

            const snapContainer =
                document.getElementById(
                    'snap-container'
                );

            let alreadyPaid =
                @json($paymentStatus === 'paid');

            let statusInterval = null;

            function updatePaymentUI(data) {
                if (statusBadge) {
                    statusBadge.className =
                        'badge bg-'
                        + data.payment_status_class
                        + ' rounded-pill px-3 py-2';

                    statusBadge.textContent =
                        data.payment_status_label;
                }

                if (statusUpdated) {
                    statusUpdated.textContent =
                        'Status terakhir dicek: '
                        + data.checked_at;
                }

                updateStoredOrderStatus(data);

                if (!data.is_paid) {
                    if (
                        ['failed', 'expired', 'refunded']
                            .includes(data.payment_status)
                    ) {
                        if (statusInterval) {
                            window.clearInterval(
                                statusInterval
                            );
                        }

                        if (snapContainer) {
                            snapContainer.innerHTML =
                                '<div class="alert alert-danger rounded-brand m-0">'
                                + '<strong>Pembayaran tidak dapat dilanjutkan.</strong><br>'
                                + data.payment_status_label
                                + '. Silakan buat checkout baru untuk memperoleh QR baru.'
                                + '</div>';
                        }
                    }

                    return;
                }

                if (successAlert) {
                    successAlert.classList.remove(
                        'd-none'
                    );
                }

                if (receiptButton) {
                    receiptButton.classList.remove(
                        'disabled'
                    );

                    receiptButton.setAttribute(
                        'aria-disabled',
                        'false'
                    );

                    receiptButton.href =
                        data.receipt_url;
                }

                if (snapContainer) {
                    snapContainer.innerHTML =
                        '<div class="alert alert-success rounded-brand m-0">'
                        + '<strong>Pembayaran berhasil.</strong><br>'
                        + 'Status pembayaran telah dikonfirmasi.'
                        + '</div>';
                }

                alreadyPaid = true;

                if (statusInterval) {
                    window.clearInterval(
                        statusInterval
                    );
                }
            }

            function checkPaymentStatus(forceCheck) {
                if (
                    !shouldCheckPaymentStatus
                    || alreadyPaid
                    || (document.hidden && !forceCheck)
                ) {
                    return Promise.resolve(null);
                }

                if (verifyStatusButton) {
                    verifyStatusButton.disabled = true;
                    verifyStatusButton.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                        + 'Memeriksa...';
                }

                return fetch(
                    statusUrl,
                    {
                        method: 'GET',

                        headers: {
                            'Accept':
                                'application/json',

                            'X-Requested-With':
                                'XMLHttpRequest'
                        },

                        cache:
                            'no-store'
                    }
                )
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error(
                                'Status gagal diperiksa.'
                            );
                        }

                        return response.json();
                    })
                    .then(updatePaymentUI)
                    .catch(function () {})
                    .finally(function () {
                        if (verifyStatusButton && !alreadyPaid) {
                            verifyStatusButton.disabled = false;
                            verifyStatusButton.innerHTML =
                                '<i class="fa fa-arrows-rotate me-2"></i>'
                                + 'Periksa Status';
                        }
                    });
            }

            window.checkPaymentStatus =
                checkPaymentStatus;

            if (
                shouldCheckPaymentStatus
                && !alreadyPaid
            ) {
                checkPaymentStatus();

                statusInterval =
                    window.setInterval(
                        checkPaymentStatus,
                        5000
                    );
            }

            document.addEventListener(
                'visibilitychange',
                function () {
                    if (
                        !document.hidden
                        && shouldCheckPaymentStatus
                        && !alreadyPaid
                    ) {
                        checkPaymentStatus();
                    }
                }
            );

            saveOrderHistory();
        });
    </script>
@endsection
