@extends('customer.layouts.master')

@section('title', 'Cek Status Pesanan - Quin Salon')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | Data pencarian
    |--------------------------------------------------------------------------
    */

    $hasOrder = filled($order ?? null);

    $paymentData = $payment ?? null;
    $bookingData = $booking ?? null;
    $contactData = $contact ?? null;
    $receiptUrlValue = $receiptUrl ?? null;

    $paymentStatus =
        $paymentData->payment_status
        ?? null;

    $orderStatus = $hasOrder
        ? ($order->status ?? null)
        : null;

    $bookingStatus =
        $bookingData->booking_status
        ?? null;

    /*
    |--------------------------------------------------------------------------
    | Kode awal dari URL, cookie, atau hasil pencarian
    |--------------------------------------------------------------------------
    */

    $initialOrderCode = (string) old(
        'order_code',
        $hasOrder
            ? ($order->order_code ?? '')
            : request(
                'order_code',
                request()->cookie(
                    'quin_salon_last_order_code',
                    ''
                )
            )
    );

    /*
    |--------------------------------------------------------------------------
    | Label status
    |--------------------------------------------------------------------------
    */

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

    $orderLabels = [
        'pending' => 'Menunggu Pembayaran/Konfirmasi',
        'confirmed' => 'Pesanan Dikonfirmasi',
        'booked' => 'Jadwal Sewa Tercatat',
        'in_progress' => 'Sedang Disewa',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'success' => 'Selesai',
    ];

    $orderBadges = [
        'pending' => 'warning text-dark',
        'confirmed' => 'primary',
        'booked' => 'info',
        'in_progress' => 'secondary',
        'completed' => 'success',
        'cancelled' => 'danger',
        'success' => 'success',
    ];

    $bookingLabels = [
        'pending' => 'Menunggu Jadwal Sewa',
        'scheduled' => 'Jadwal Sewa Tercatat',
        'rescheduled' => 'Jadwal Diubah',
        'picked_up' => 'Barang Sudah Diambil',
        'done' => 'Sewa Selesai',
        'cancelled' => 'Booking Dibatalkan',
        'returned' => 'Barang Sudah Dikembalikan',
    ];

    $bookingBadges = [
        'pending' => 'warning text-dark',
        'scheduled' => 'primary',
        'rescheduled' => 'info',
        'picked_up' => 'secondary',
        'done' => 'success',
        'cancelled' => 'danger',
        'returned' => 'success',
    ];

    $paymentLabel = $paymentLabels[$paymentStatus]
        ?? 'Belum Ada Pembayaran';

    $paymentBadge = $paymentBadges[$paymentStatus]
        ?? 'secondary';

    $orderLabel = $orderLabels[$orderStatus]
        ?? (
            $orderStatus
                ? ucwords(
                    str_replace(
                        '_',
                        ' ',
                        $orderStatus
                    )
                )
                : '-'
        );

    $orderBadge = $orderBadges[$orderStatus]
        ?? 'secondary';

    $bookingLabel = $bookingLabels[$bookingStatus]
        ?? (
            $bookingStatus
                ? ucwords(
                    str_replace(
                        '_',
                        ' ',
                        $bookingStatus
                    )
                )
                : '-'
        );

    $bookingBadge = $bookingBadges[$bookingStatus]
        ?? 'secondary';

    /*
    |--------------------------------------------------------------------------
    | Relasi hasil pencarian
    |--------------------------------------------------------------------------
    */

    $customer = $hasOrder
        ? ($order->user ?? null)
        : null;

    $orderItems = $hasOrder
        ? collect(
            $order->orderItems
            ?? []
        )
        : collect();

    $orderBundles = $hasOrder
        ? collect(
            $order->orderBundles
            ?? []
        )
        : collect();

    $bookings = $hasOrder
        ? collect(
            $order->rentalBookings
            ?? []
        )
        : collect();

    /*
    |--------------------------------------------------------------------------
    | Rincian pesanan
    |--------------------------------------------------------------------------
    */

    $orderedRows = collect();

    if ($hasOrder) {
        $orderedRows = $orderItems->flatMap(
            function ($orderItem) {
                $variantRelations = collect(
                    $orderItem->orderItemVariants
                    ?? []
                );

                if ($variantRelations->isNotEmpty()) {
                    return $variantRelations->map(
                        function (
                            $orderItemVariant
                        ) use ($orderItem) {
                            $item = $orderItem->item
                                ?? null;

                            return [
                                'name' => $item->name
                                    ?? 'Item tidak ditemukan',

                                'category' =>
                                    $item->category->cat_name
                                    ?? $item->category->name
                                    ?? '-',

                                'variant' =>
                                    $orderItemVariant->itemVariant
                                    ?? null,

                                'qty' =>
                                    $orderItemVariant->qty
                                    ?? $orderItem->quantity
                                    ?? 1,

                                'unit_price' =>
                                    $orderItemVariant->unit_price
                                    ?? $orderItem->price
                                    ?? 0,

                                'subtotal_price' =>
                                    $orderItemVariant->subtotal_price
                                    ?? $orderItem->total_price
                                    ?? 0,
                            ];
                        }
                    );
                }

                $item = $orderItem->item ?? null;

                return collect([
                    [
                        'name' => $item->name
                            ?? 'Item tidak ditemukan',

                        'category' =>
                            $item->category->cat_name
                            ?? $item->category->name
                            ?? '-',

                        'variant' => null,

                        'qty' =>
                            $orderItem->quantity
                            ?? 1,

                        'unit_price' =>
                            $orderItem->price
                            ?? 0,

                        'subtotal_price' =>
                            $orderItem->total_price
                            ?? 0,
                    ],
                ]);
            }
        );

        foreach ($orderBundles as $orderBundle) {
            $orderedRows->push([
                'name' =>
                    $orderBundle->bundle->bundle_name
                    ?? 'Paket Rekomendasi',

                'category' => 'Paket Quin Salon',
                'variant' => null,

                'qty' =>
                    $orderBundle->quantity
                    ?? 1,

                'unit_price' =>
                    $orderBundle->price
                    ?? 0,

                'subtotal_price' =>
                    $orderBundle->total_price
                    ?? 0,
            ]);
        }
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

    /*
    |--------------------------------------------------------------------------
    | Data tersamarkan untuk hasil pencarian
    |--------------------------------------------------------------------------
    */

    $maskName = function ($name) {
        $name = trim((string) $name);

        if ($name === '' || $name === '-') {
            return '-';
        }

        return collect(
            preg_split('/\s+/', $name)
        )
            ->filter()
            ->map(function ($part) {
                return mb_strtoupper(
                    mb_substr($part, 0, 1)
                ) . str_repeat(
                    '*',
                    max(
                        3,
                        min(
                            6,
                            mb_strlen($part) - 1
                        )
                    )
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

        if ($digits === '') {
            return '-';
        }

        if (strlen($digits) <= 6) {
            return substr($digits, 0, 2)
                . '***'
                . substr($digits, -2);
        }

        return substr($digits, 0, 4)
            . str_repeat(
                '*',
                max(
                    4,
                    strlen($digits) - 7
                )
            )
            . substr($digits, -3);
    };

    $trackedOrderData = null;

    if ($hasOrder) {
        $trackedOrderData = [
            'order_code' => $order->order_code,

            'masked_name' => $maskName(
                $customer->fullname
                ?? '-'
            ),

            'masked_phone' => $maskPhone(
                $customer->phone
                ?? '-'
            ),

            'created_at' => $formatDate(
                $order->created_at,
                'd-m-Y H:i'
            ),

            'grand_total' => (float) (
                $order->grand_total
                ?? 0
            ),

            'grand_total_formatted' => $formatPrice(
                $order->grand_total
                ?? 0
            ),

            'payment_status' =>
                $paymentStatus
                ?? 'pending',

            'payment_status_label' =>
                $paymentLabel,

            'order_status' =>
                $orderStatus
                ?? 'pending',

            'tracking_url' => route(
                'order.track.index',
                [
                    'order_code' =>
                        $order->order_code,
                ]
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Admin dan struk
    |--------------------------------------------------------------------------
    */

    $adminWhatsappUrl = null;

    if ($hasOrder) {
        try {
            $adminWhatsappUrl = app(
                \App\Services\WhatsappMessageService::class
            )->customerAskAdminFromOrder($order);
        } catch (\Throwable $th) {
            $adminWhatsappUrl = null;
        }
    }

    if (
        !$adminWhatsappUrl
        && $contactData
    ) {
        $adminWhatsappUrl =
            $contactData->whatsapp_url
            ?? null;
    }

    $receiptAvailable =
        filled($receiptUrlValue)
        && $paymentStatus === 'paid';
@endphp

{{-- HERO --}}
<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-magnifying-glass me-2"></i>
                        Quin Salon • Cek Pesanan
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Cek Status Pesanan Anda
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Pilih salah satu pesanan yang pernah dibuat
                        melalui perangkat ini, lalu masukkan nomor WhatsApp
                        lengkap untuk verifikasi.
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        <a
                            href="#order-tracking-content"
                            class="btn btn-brand rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-arrow-down me-2"></i>
                            Cek Sekarang
                        </a>

                        <a
                            href="{{ route('catalog') }}"
                            class="btn btn-ghost-light rounded-pill px-4 py-3"
                        >
                            <i class="fa fa-shirt me-2"></i>
                            Lihat Katalog
                        </a>

                        @if($adminWhatsappUrl)
                            <a
                                href="{{ $adminWhatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-cream rounded-pill px-4 py-3"
                            >
                                <i class="fa-brands fa-whatsapp me-2"></i>
                                Chat Admin
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        @if($hasOrder)
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Status Terbaru
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2 text-break">
                                {{ $order->order_code }}
                            </h3>

                            <button
                                type="button"
                                class="btn btn-brand-outline rounded-pill mb-4"
                                data-copy-order="{{ $order->order_code }}"
                            >
                                <i class="fa fa-copy me-2"></i>

                                <span class="copy-order-label">
                                    Salin Kode Order
                                </span>
                            </button>

                            <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                                <small class="text-white-muted d-block mb-1">
                                    Grand total
                                </small>

                                <div class="display-6 fw-bold mb-0">
                                    {{ $formatPrice(
                                        $order->grand_total
                                        ?? 0
                                    ) }}
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    Pembayaran
                                </span>

                                <span
                                    id="orderTrackPaymentBadge"
                                    class="badge bg-{{ $paymentBadge }} rounded-pill px-3 py-2"
                                >
                                    {{ $paymentLabel }}
                                </span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                                <span class="text-soft">
                                    Pesanan
                                </span>

                                <span class="badge bg-{{ $orderBadge }} rounded-pill px-3 py-2">
                                    {{ $orderLabel }}
                                </span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3">
                                <span class="text-soft">
                                    Booking
                                </span>

                                <span class="badge bg-{{ $bookingBadge }} rounded-pill px-3 py-2">
                                    {{ $bookingLabel }}
                                </span>
                            </div>

                            <small
                                id="orderTrackStatusUpdated"
                                class="text-soft d-block mt-2"
                            >
                                Status terakhir dicek saat halaman dibuka.
                            </small>
                        @else
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Riwayat Perangkat
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-3">
                                Pesanan Anda Akan Muncul
                            </h3>

                            <p class="text-soft mb-0">
                                Sistem akan menampilkan maksimal lima
                                pesanan terakhir yang pernah dibuat
                                melalui browser ini.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- KONTEN --}}
<section
    id="order-tracking-content"
    class="container-fluid py-5 section-cream"
>
    <div class="container py-lg-4">
        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <strong>
                    Pesanan tidak ditemukan.
                </strong>

                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>
                            {{ $error }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        <div class="alert alert-info border-0 rounded-brand shadow-brand mb-4 qs-reveal">
            <div class="d-flex gap-3">
                <i class="fa fa-shield-halved fs-4 mt-1"></i>

                <div>
                    <strong>
                        Data customer tetap aman
                    </strong>

                    <div class="small mt-1">
                        Daftar di bawah hanya menampilkan pesanan yang
                        tersimpan pada browser ini. Nama dan nomor WhatsApp
                        disamarkan. Detail pesanan hanya dibuka setelah
                        kode order dan nomor WhatsApp lengkap cocok.
                    </div>
                </div>
            </div>
        </div>

        {{-- RIWAYAT ORDER PERANGKAT --}}
        <div
            id="recentOrdersSection"
            class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal d-none"
        >
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                    <div>
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Pesanan dari Perangkat Ini
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-2">
                            Pilih Pesanan Anda
                        </h3>

                        <p class="text-soft mb-0">
                            Kenali pesanan berdasarkan nama tersamarkan,
                            empat digit nomor, tanggal, total, dan status.
                        </p>
                    </div>

                    <span
                        id="recentOrdersCount"
                        class="badge bg-brand rounded-pill align-self-start px-3 py-2"
                    >
                        0 pesanan
                    </span>
                </div>

                <div
                    id="recentOrdersList"
                    class="row g-3"
                ></div>
            </div>
        </div>

        <div
            id="recentOrdersEmpty"
            class="alert alert-warning border-0 rounded-brand shadow-brand mb-4 d-none"
        >
            <div class="d-flex gap-3">
                <i class="fa fa-clock-rotate-left fs-4 mt-1"></i>

                <div>
                    <strong>
                        Belum ada riwayat pesanan pada perangkat ini
                    </strong>

                    <div class="small mt-1">
                        Masukkan kode order secara manual atau hubungi admin
                        jika kode order hilang.
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            {{-- FORM --}}
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Form Verifikasi
                        </span>

                        <h4 class="fw-bold text-brand-dark mb-3">
                            Cek Pesanan
                        </h4>

                        <p class="text-soft mb-4">
                            Pilih pesanan di atas atau masukkan kode order
                            secara manual.
                        </p>

                        <form
                            id="orderTrackingForm"
                            action="{{ route('order.track.check') }}"
                            method="POST"
                        >
                            @csrf

                            <div class="mb-3">
                                <label
                                    for="order_code"
                                    class="form-label fw-bold text-brand-dark"
                                >
                                    Kode Order
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="input-group">
                                    <input
                                        type="text"
                                        name="order_code"
                                        id="order_code"
                                        value="{{ $initialOrderCode }}"
                                        maxlength="255"
                                        class="form-control py-3 text-uppercase @error('order_code') is-invalid @enderror"
                                        placeholder="Contoh: ORD-20260718-ABC123"
                                        autocomplete="off"
                                        required
                                    >

                                    <button
                                        type="button"
                                        id="copyInputOrderButton"
                                        class="btn btn-brand-outline px-3"
                                        title="Salin kode order"
                                    >
                                        <i class="fa fa-copy"></i>
                                    </button>

                                    @error('order_code')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <small
                                    id="selectedOrderNotice"
                                    class="text-success d-none mt-2"
                                >
                                    <i class="fa fa-circle-check me-1"></i>
                                    Kode pesanan telah dipilih.
                                </small>
                            </div>

                            <div class="mb-4">
                                <label
                                    for="phone"
                                    class="form-label fw-bold text-brand-dark"
                                >
                                    Nomor WhatsApp Lengkap
                                    <span class="text-danger">*</span>
                                </label>

                                <input
                                    type="tel"
                                    name="phone"
                                    id="phone"
                                    value="{{ old('phone') }}"
                                    maxlength="20"
                                    inputmode="tel"
                                    class="form-control rounded-pill py-3 @error('phone') is-invalid @enderror"
                                    placeholder="Contoh: 08123456789"
                                    autocomplete="tel"
                                    required
                                >

                                @error('phone')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror

                                <small class="text-soft d-block mt-2">
                                    Nomor harus sama dengan nomor yang
                                    dimasukkan ketika checkout.
                                </small>
                            </div>

                            <button
                                type="submit"
                                id="checkOrderButton"
                                class="btn btn-brand rounded-pill w-100 py-3"
                            >
                                <i class="fa fa-magnifying-glass me-2"></i>
                                Cek Status Pesanan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Lupa Kode?
                        </span>

                        <p class="text-soft mb-3">
                            Jika riwayat browser telah dihapus atau Anda
                            menggunakan perangkat lain, hubungi admin dengan
                            menyebutkan nama dan nomor WhatsApp.
                        </p>

                        @if($adminWhatsappUrl)
                            <a
                                href="{{ $adminWhatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-success rounded-pill w-100 py-3"
                            >
                                <i class="fa-brands fa-whatsapp me-2"></i>
                                Hubungi Admin
                            </a>
                        @else
                            <a
                                href="#footer"
                                class="btn btn-brand-outline rounded-pill w-100 py-3"
                            >
                                <i class="fa fa-phone me-2"></i>
                                Lihat Kontak Admin
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- HASIL --}}
            <div class="col-lg-8">
                @if($hasOrder)
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        Status Pesanan
                                    </span>

                                    <h3 class="fw-bold text-brand-dark mb-2 text-break">
                                        {{ $order->order_code }}
                                    </h3>

                                    <p class="text-soft mb-0">
                                        Ringkasan pembayaran, pesanan,
                                        dan booking.
                                    </p>
                                </div>

                                <div class="d-flex flex-wrap gap-2 align-self-start">
                                    <button
                                        type="button"
                                        class="btn btn-brand-outline rounded-pill"
                                        data-copy-order="{{ $order->order_code }}"
                                    >
                                        <i class="fa fa-copy me-2"></i>

                                        <span class="copy-order-label">
                                            Salin Kode
                                        </span>
                                    </button>

                                    @if($receiptUrlValue)
                                        <a
                                            id="orderTrackReceiptButton"
                                            href="{{ $receiptUrlValue }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-brand rounded-pill {{ $receiptAvailable ? '' : 'disabled' }}"
                                            aria-disabled="{{ $receiptAvailable ? 'false' : 'true' }}"
                                        >
                                            <i class="fa fa-receipt me-2"></i>
                                            Lihat Struk
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">
                                            Pembayaran
                                        </small>

                                        <span
                                            id="orderTrackPaymentBadgeCard"
                                            class="badge bg-{{ $paymentBadge }} rounded-pill px-3 py-2"
                                        >
                                            {{ $paymentLabel }}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">
                                            Status Order
                                        </small>

                                        <span class="badge bg-{{ $orderBadge }} rounded-pill px-3 py-2">
                                            {{ $orderLabel }}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">
                                            Status Booking
                                        </small>

                                        <span class="badge bg-{{ $bookingBadge }} rounded-pill px-3 py-2">
                                            {{ $bookingLabel }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">
                                            Nama Customer
                                        </small>

                                        <strong class="text-brand-dark">
                                            {{ $customer->fullname ?? '-' }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">
                                            Nomor WhatsApp
                                        </small>

                                        <strong class="text-brand-dark">
                                            {{ $customer->phone ?? '-' }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">
                                            Metode Pembayaran
                                        </small>

                                        <strong class="text-brand-dark">
                                            {{ strtoupper(
                                                $paymentData->method
                                                ?? $order->payment_method
                                                ?? '-'
                                            ) }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">
                                            Tanggal Order
                                        </small>

                                        <strong class="text-brand-dark">
                                            {{ $formatDate(
                                                $order->created_at,
                                                'd-m-Y H:i'
                                            ) }}
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($bookingData)
                        <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                            <div class="card-body p-4 p-lg-5">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Jadwal Booking
                                </span>

                                <h3 class="fw-bold text-brand-dark mb-4">
                                    Informasi Sewa
                                </h3>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">
                                                Kode Booking
                                            </small>

                                            <strong class="text-brand-dark">
                                                {{ $bookingData->booking_code ?? '-' }}
                                            </strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">
                                                Tanggal Acara
                                            </small>

                                            <strong class="text-brand-dark">
                                                {{ $formatDate(
                                                    $bookingData->event_date
                                                ) }}
                                            </strong>
                                        </div>
                                    </div>

                                    @if($bookingData->rental_start || $bookingData->rental_end)
                                        <div class="col-md-6">
                                            <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                                <small class="text-soft d-block">Mulai Sewa Barang</small>
                                                <strong class="text-brand-dark">
                                                    {{ $formatDate($bookingData->rental_start) }}
                                                </strong>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                                <small class="text-soft d-block">Selesai Sewa Barang</small>
                                                <strong class="text-brand-dark">
                                                    {{ $formatDate($bookingData->rental_end) }}
                                                </strong>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($order->serviceAppointments->isNotEmpty())
                        <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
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
                                            <small class="text-soft d-block">
                                                {{ $formatDate($appointment->starts_at, 'd-m-Y H:i') }}
                                                - {{ $formatDate($appointment->ends_at, 'H:i') }} WIB
                                            </small>
                                            <small class="text-soft d-block">
                                                {{ $appointment->people_count }} orang ·
                                                {{ \App\Support\MakeupServiceOptions::locationLabel($appointment->location_type) }}
                                            </small>
                                            @if($appointment->location_address)
                                                <small class="text-soft d-block">{{ $appointment->location_address }}</small>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        Rincian Pesanan
                                    </span>

                                    <h3 class="fw-bold text-brand-dark mb-2">
                                        Item dan Paket
                                    </h3>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $orderedRows->count() }} rincian
                                </span>
                            </div>

                            @if($orderedRows->isNotEmpty())
                                <div class="vstack gap-3">
                                    @foreach($orderedRows as $row)
                                        @php
                                            $variant = $row['variant'] ?? null;
                                        @endphp

                                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-6">
                                                    <h6 class="fw-bold text-brand-dark mb-1">
                                                        {{ $row['name'] }}
                                                    </h6>

                                                    <div class="d-flex flex-wrap gap-1">
                                                        <span class="badge bg-white text-brand-dark border rounded-pill">
                                                            {{ $row['category'] }}
                                                        </span>

                                                        @if($variant)
                                                            <span class="badge badge-soft-brand rounded-pill">
                                                                {{ $variant->size ?? '-' }}

                                                                @if(!empty($variant->color))
                                                                    /
                                                                    {{ $variant->color }}
                                                                @endif
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="col-6 col-md-2">
                                                    <small class="text-soft d-block">
                                                        Qty
                                                    </small>

                                                    <strong class="text-brand-dark">
                                                        {{ $row['qty'] }}
                                                    </strong>
                                                </div>

                                                <div class="col-6 col-md-2">
                                                    <small class="text-soft d-block">
                                                        Harga
                                                    </small>

                                                    <strong class="text-brand-dark">
                                                        {{ $formatPrice(
                                                            $row['unit_price']
                                                        ) }}
                                                    </strong>
                                                </div>

                                                <div class="col-md-2 text-md-end">
                                                    <small class="text-soft d-block">
                                                        Subtotal
                                                    </small>

                                                    <strong class="text-brand">
                                                        {{ $formatPrice(
                                                            $row['subtotal_price']
                                                        ) }}
                                                    </strong>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-warning rounded-brand mb-0">
                                    Rincian pesanan belum tersedia.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Pembayaran
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-4">
                                Total Transaksi
                            </h3>

                            <div class="bg-cream-soft border-cream rounded-brand p-4">
                                <div class="d-flex justify-content-between mb-3">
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

                                <div class="d-flex justify-content-between mb-3">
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

                                <hr>

                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-brand-dark">
                                        Grand Total
                                    </strong>

                                    <strong class="fs-4 text-brand">
                                        {{ $formatPrice(
                                            $order->grand_total
                                            ?? 0
                                        ) }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body text-center p-5">
                            <div class="empty-icon mb-3">
                                <i class="fa fa-clipboard-list"></i>
                            </div>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Pilih Pesanan Anda
                            </h3>

                            <p class="text-soft mb-4">
                                Pilih salah satu riwayat pesanan di atas,
                                lalu masukkan nomor WhatsApp pada form.
                            </p>

                            <a
                                href="{{ route('catalog') }}"
                                class="btn btn-brand rounded-pill px-4 py-3"
                            >
                                <i class="fa fa-shirt me-2"></i>
                                Lihat Katalog
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const recentOrdersKey =
        'quin_salon_recent_orders';

    const lastOrderKey =
        'quin_salon_last_order_code';

    const recentOrdersSection =
        document.getElementById(
            'recentOrdersSection'
        );

    const recentOrdersEmpty =
        document.getElementById(
            'recentOrdersEmpty'
        );

    const recentOrdersList =
        document.getElementById(
            'recentOrdersList'
        );

    const recentOrdersCount =
        document.getElementById(
            'recentOrdersCount'
        );

    const orderCodeInput =
        document.getElementById(
            'order_code'
        );

    const phoneInput =
        document.getElementById(
            'phone'
        );

    const selectedOrderNotice =
        document.getElementById(
            'selectedOrderNotice'
        );

    const copyInputOrderButton =
        document.getElementById(
            'copyInputOrderButton'
        );

    const trackedOrder =
        @json($trackedOrderData);

    /*
    |--------------------------------------------------------------------------
    | Escape tidak dibutuhkan karena teks dimasukkan dengan textContent
    |--------------------------------------------------------------------------
    */

    function getRecentOrders() {
        try {
            const storedOrders =
                localStorage.getItem(
                    recentOrdersKey
                );

            if (!storedOrders) {
                return [];
            }

            const parsedOrders =
                JSON.parse(storedOrders);

            return Array.isArray(parsedOrders)
                ? parsedOrders
                : [];
        } catch (error) {
            return [];
        }
    }

    function saveRecentOrders(orders) {
        try {
            localStorage.setItem(
                recentOrdersKey,
                JSON.stringify(
                    orders.slice(0, 5)
                )
            );
        } catch (error) {
            /*
             * Halaman tetap berjalan.
             */
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Simpan hasil tracking jika berhasil ditemukan
    |--------------------------------------------------------------------------
    */

    function saveTrackedOrder() {
        if (
            !trackedOrder
            || !trackedOrder.order_code
        ) {
            return;
        }

        let orders = getRecentOrders();

        orders = orders.filter(
            function (order) {
                return order.order_code
                    !== trackedOrder.order_code;
            }
        );

        orders.unshift(
            trackedOrder
        );

        saveRecentOrders(orders);

        try {
            localStorage.setItem(
                lastOrderKey,
                trackedOrder.order_code
            );
        } catch (error) {}

        const cookieLifetime =
            60 * 60 * 24 * 180;

        document.cookie =
            'quin_salon_last_order_code='
            + encodeURIComponent(
                trackedOrder.order_code
            )
            + '; path=/'
            + '; max-age='
            + cookieLifetime
            + '; SameSite=Lax';
    }

    /*
    |--------------------------------------------------------------------------
    | Pilih kode order
    |--------------------------------------------------------------------------
    */

    function selectOrder(orderCode) {
        if (
            !orderCodeInput
            || !orderCode
        ) {
            return;
        }

        orderCodeInput.value =
            String(orderCode)
                .trim()
                .toUpperCase();

        if (selectedOrderNotice) {
            selectedOrderNotice.classList.remove(
                'd-none'
            );
        }

        orderCodeInput.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        window.setTimeout(
            function () {
                if (phoneInput) {
                    phoneInput.focus();
                }
            },
            400
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Membuat kartu riwayat
    |--------------------------------------------------------------------------
    */

    function createInfoRow(
        label,
        value
    ) {
        const row =
            document.createElement('div');

        row.className =
            'd-flex justify-content-between gap-3 mb-2';

        const labelElement =
            document.createElement('span');

        labelElement.className =
            'text-soft small';

        labelElement.textContent =
            label;

        const valueElement =
            document.createElement('strong');

        valueElement.className =
            'text-brand-dark small text-end';

        valueElement.textContent =
            value || '-';

        row.appendChild(
            labelElement
        );

        row.appendChild(
            valueElement
        );

        return row;
    }

    function createOrderCard(order) {
        const column =
            document.createElement('div');

        column.className =
            'col-md-6';

        const card =
            document.createElement('div');

        card.className =
            'card border-cream rounded-brand h-100 qs-hover-lift';

        const body =
            document.createElement('div');

        body.className =
            'card-body p-4';

        const header =
            document.createElement('div');

        header.className =
            'd-flex justify-content-between align-items-start gap-2 mb-3';

        const code =
            document.createElement('h5');

        code.className =
            'fw-bold text-brand-dark text-break mb-0';

        code.textContent =
            order.order_code || '-';

        const status =
            document.createElement('span');

        status.className =
            'badge badge-soft-brand rounded-pill';

        status.textContent =
            order.payment_status_label
            || 'Status belum tersedia';

        header.appendChild(code);
        header.appendChild(status);

        body.appendChild(header);

        body.appendChild(
            createInfoRow(
                'Nama',
                order.masked_name || '-'
            )
        );

        body.appendChild(
            createInfoRow(
                'WhatsApp',
                order.masked_phone || '-'
            )
        );

        body.appendChild(
            createInfoRow(
                'Tanggal',
                order.created_at || '-'
            )
        );

        body.appendChild(
            createInfoRow(
                'Total',
                order.grand_total_formatted || '-'
            )
        );

        const alert =
            document.createElement('div');

        alert.className =
            'alert bg-cream-soft border-cream rounded-brand py-2 px-3 mt-3 mb-3';

        const alertText =
            document.createElement('small');

        alertText.className =
            'text-soft';

        alertText.textContent =
            'Pastikan nama, nomor akhir WhatsApp, tanggal, dan total sesuai dengan pesanan Anda.';

        alert.appendChild(alertText);
        body.appendChild(alert);

        const button =
            document.createElement('button');

        button.type = 'button';

        button.className =
            'btn btn-brand rounded-pill w-100 py-3';

        button.innerHTML =
            '<i class="fa fa-check me-2"></i>'
            + 'Gunakan Kode Ini';

        button.addEventListener(
            'click',
            function () {
                selectOrder(
                    order.order_code
                );
            }
        );

        body.appendChild(button);
        card.appendChild(body);
        column.appendChild(card);

        return column;
    }

    function renderRecentOrders() {
        const orders =
            getRecentOrders();

        if (!recentOrdersList) {
            return;
        }

        recentOrdersList.innerHTML = '';

        if (orders.length === 0) {
            if (recentOrdersSection) {
                recentOrdersSection.classList.add(
                    'd-none'
                );
            }

            if (recentOrdersEmpty) {
                recentOrdersEmpty.classList.remove(
                    'd-none'
                );
            }

            return;
        }

        if (recentOrdersSection) {
            recentOrdersSection.classList.remove(
                'd-none'
            );
        }

        if (recentOrdersEmpty) {
            recentOrdersEmpty.classList.add(
                'd-none'
            );
        }

        if (recentOrdersCount) {
            recentOrdersCount.textContent =
                orders.length + ' pesanan';
        }

        orders.forEach(function (order) {
            recentOrdersList.appendChild(
                createOrderCard(order)
            );
        });

        /*
         * Isi otomatis order paling baru apabila input kosong.
         */
        if (
            orderCodeInput
            && !orderCodeInput.value.trim()
            && orders[0]
            && orders[0].order_code
        ) {
            orderCodeInput.value =
                String(
                    orders[0].order_code
                ).toUpperCase();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Salin teks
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
        if (!button) {
            return;
        }

        const label =
            button.querySelector(
                '.copy-order-label'
            );

        const originalText = label
            ? label.textContent
            : '';

        button.classList.add(
            'btn-success'
        );

        if (label) {
            label.textContent =
                'Berhasil Disalin';
        }

        window.setTimeout(
            function () {
                button.classList.remove(
                    'btn-success'
                );

                if (label) {
                    label.textContent =
                        originalText;
                }
            },
            1800
        );
    }

    function copyText(
        text,
        button
    ) {
        if (!text) {
            return;
        }

        if (
            navigator.clipboard
            && window.isSecureContext
        ) {
            navigator.clipboard
                .writeText(text)
                .then(function () {
                    showCopied(button);
                })
                .catch(function () {
                    if (fallbackCopy(text)) {
                        showCopied(button);
                    }
                });

            return;
        }

        if (fallbackCopy(text)) {
            showCopied(button);
        }
    }

    document
        .querySelectorAll(
            '[data-copy-order]'
        )
        .forEach(function (button) {
            button.addEventListener(
                'click',
                function () {
                    copyText(
                        button.getAttribute(
                            'data-copy-order'
                        ),
                        button
                    );
                }
            );
        });

    if (copyInputOrderButton) {
        copyInputOrderButton.addEventListener(
            'click',
            function () {
                const code =
                    orderCodeInput
                        ? orderCodeInput.value
                            .trim()
                            .toUpperCase()
                        : '';

                copyText(
                    code,
                    copyInputOrderButton
                );
            }
        );
    }

    if (orderCodeInput) {
        orderCodeInput.addEventListener(
            'input',
            function () {
                orderCodeInput.value =
                    orderCodeInput.value
                        .toUpperCase();
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Polling status pembayaran hasil pencarian
    |--------------------------------------------------------------------------
    */

    @if(
        $hasOrder
        && $paymentData
        && $paymentStatus !== 'paid'
    )
        const statusUrl =
            @json(
                route(
                    'checkout.payment.status',
                    $order->order_code
                )
            );

        const fallbackReceiptUrl =
            @json($receiptUrlValue);

        const paymentBadges = [
            document.getElementById(
                'orderTrackPaymentBadge'
            ),

            document.getElementById(
                'orderTrackPaymentBadgeCard'
            )
        ].filter(Boolean);

        const statusUpdated =
            document.getElementById(
                'orderTrackStatusUpdated'
            );

        const receiptButtons = [
            document.getElementById(
                'orderTrackReceiptButton'
            )
        ].filter(Boolean);

        let isPaid = false;
        let statusInterval = null;

        function updateRecentOrderStatus(data) {
            const orders =
                getRecentOrders();

            const updatedOrders =
                orders.map(
                    function (order) {
                        if (
                            order.order_code
                            !== @json($order->order_code)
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

            saveRecentOrders(
                updatedOrders
            );
        }

        function updatePaymentStatus(data) {
            paymentBadges.forEach(
                function (badge) {
                    badge.className =
                        'badge bg-'
                        + data.payment_status_class
                        + ' rounded-pill px-3 py-2';

                    badge.textContent =
                        data.payment_status_label;
                }
            );

            if (statusUpdated) {
                statusUpdated.textContent =
                    'Status terakhir dicek: '
                    + data.checked_at;
            }

            updateRecentOrderStatus(data);
            renderRecentOrders();

            if (!data.is_paid) {
                return;
            }

            isPaid = true;

            receiptButtons.forEach(
                function (button) {
                    button.classList.remove(
                        'disabled'
                    );

                    button.setAttribute(
                        'aria-disabled',
                        'false'
                    );

                    button.href =
                        data.receipt_url
                        || fallbackReceiptUrl
                        || '#';
                }
            );

            if (statusInterval) {
                window.clearInterval(
                    statusInterval
                );
            }
        }

        function checkStatus() {
            if (
                isPaid
                || document.hidden
            ) {
                return;
            }

            fetch(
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
                .then(updatePaymentStatus)
                .catch(function () {});
        }

        checkStatus();

        statusInterval =
            window.setInterval(
                checkStatus,
                7000
            );

        document.addEventListener(
            'visibilitychange',
            function () {
                if (
                    !document.hidden
                    && !isPaid
                ) {
                    checkStatus();
                }
            }
        );
    @endif

    saveTrackedOrder();
    renderRecentOrders();
});
</script>
@endsection
