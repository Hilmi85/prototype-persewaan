@extends('customer.layouts.master')

@section('title', 'Cek Status Pesanan - Quin Salon')

@section('content')
@php
    $hasOrder = filled($order ?? null);
    $paymentStatus = $payment->payment_status ?? null;
    $orderStatus = $order->status ?? null;
    $bookingStatus = $booking->booking_status ?? null;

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

    $paymentLabel = $paymentLabels[$paymentStatus] ?? 'Belum Ada Pembayaran';
    $paymentBadge = $paymentBadges[$paymentStatus] ?? 'secondary';
    $orderLabel = $orderLabels[$orderStatus] ?? ($orderStatus ? ucwords(str_replace('_', ' ', $orderStatus)) : '-');
    $orderBadge = $orderBadges[$orderStatus] ?? 'secondary';
    $bookingLabel = $bookingLabels[$bookingStatus] ?? ($bookingStatus ? ucwords(str_replace('_', ' ', $bookingStatus)) : '-');
    $bookingBadge = $bookingBadges[$bookingStatus] ?? 'secondary';

    $orderItems = $hasOrder ? collect($order->orderItems ?? []) : collect();
    $orderBundles = $hasOrder ? collect($order->orderBundles ?? []) : collect();
    $bookings = $hasOrder ? collect($order->rentalBookings ?? []) : collect();

    $orderedRows = collect();

    if ($hasOrder) {
        $orderedRows = $orderItems->flatMap(function ($orderItem) {
            if ($orderItem->orderItemVariants && $orderItem->orderItemVariants->count()) {
                return $orderItem->orderItemVariants->map(function ($orderItemVariant) use ($orderItem) {
                    return [
                        'name' => $orderItem->item->name ?? '-',
                        'category' => $orderItem->item->category->cat_name ?? '-',
                        'variant' => $orderItemVariant->itemVariant,
                        'qty' => $orderItemVariant->qty,
                        'unit_price' => $orderItemVariant->unit_price,
                        'subtotal_price' => $orderItemVariant->subtotal_price,
                    ];
                });
            }

            return collect([[
                'name' => $orderItem->item->name ?? '-',
                'category' => $orderItem->item->category->cat_name ?? '-',
                'variant' => null,
                'qty' => $orderItem->quantity,
                'unit_price' => $orderItem->price,
                'subtotal_price' => $orderItem->total_price,
            ]]);
        });

        foreach ($orderBundles as $orderBundle) {
            $orderedRows->push([
                'name' => $orderBundle->bundle->bundle_name ?? 'Paket Rekomendasi',
                'category' => 'Paket Quin Salon',
                'variant' => null,
                'qty' => $orderBundle->quantity,
                'unit_price' => $orderBundle->price,
                'subtotal_price' => $orderBundle->total_price,
            ]);
        }
    }

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $formatDate = function ($date, $format = 'd-m-Y') {
        if (!$date) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($date)->format($format);
        } catch (Throwable $th) {
            return '-';
        }
    };

    $adminWhatsappUrl = null;

    if ($hasOrder) {
        try {
            $adminWhatsappUrl = app(\App\Services\WhatsappMessageService::class)->customerAskAdminFromOrder($order);
        } catch (Throwable $th) {
            $adminWhatsappUrl = null;
        }
    }

    if (!$adminWhatsappUrl && ($contact ?? null)) {
        $adminWhatsappUrl = $contact->whatsapp_url ?? null;
    }

    $receiptAvailable = $receiptUrl && $paymentStatus === 'paid';
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-magnifying-glass me-2"></i>Quin Salon • Cek Pesanan
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Cek Status Pesanan Anda
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Masukkan kode order dan nomor WhatsApp yang digunakan saat checkout untuk melihat status pembayaran, status pesanan, jadwal booking, dan rincian item.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#order-tracking-content" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Cek Sekarang
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Lihat Katalog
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
                                <div class="h2 fw-bold text-white mb-1"><span data-count-to="{{ $hasOrder ? 1 : 0 }}">0</span></div>
                                <small class="text-white-muted">Order ditemukan</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1"><span data-count-to="{{ $orderedRows->count() }}">0</span></div>
                                <small class="text-white-muted">Rincian item</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1"><span data-count-to="{{ $bookings->count() }}">0</span></div>
                                <small class="text-white-muted">Data booking</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            {{ $hasOrder ? 'Status Terbaru' : 'Form Pencarian' }}
                        </span>

                        @if($hasOrder)
                            <h3 class="fw-bold text-brand-dark mb-2">{{ $order->order_code }}</h3>

                            <button type="button" class="btn btn-brand-outline rounded-pill mb-4" data-copy="{{ $order->order_code }}">
                                <i class="fa fa-copy me-2"></i>Salin Kode Order
                            </button>

                            <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                                <small class="text-white-muted d-block mb-1">Grand total</small>
                                <div class="display-6 fw-bold mb-0">{{ $formatPrice($order->grand_total) }}</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                                <span class="text-soft">Pembayaran</span>
                                <span id="orderTrackPaymentBadge" class="badge bg-{{ $paymentBadge }} rounded-pill px-3 py-2">{{ $paymentLabel }}</span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                                <span class="text-soft">Pesanan</span>
                                <span class="badge bg-{{ $orderBadge }} rounded-pill px-3 py-2">{{ $orderLabel }}</span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 py-3">
                                <span class="text-soft">Booking</span>
                                <span class="badge bg-{{ $bookingBadge }} rounded-pill px-3 py-2">{{ $bookingLabel }}</span>
                            </div>

                            <small id="orderTrackStatusUpdated" class="text-soft d-block mt-2">
                                Status terakhir dicek saat halaman dibuka.
                            </small>
                        @else
                            <h3 class="fw-bold text-brand-dark mb-3">Siapkan Kode Order</h3>
                            <p class="text-soft mb-4">
                                Kode order dapat dilihat pada halaman checkout berhasil atau pesan konfirmasi dari admin.
                            </p>

                            <div class="alert bg-cream-soft border-cream rounded-brand mb-0">
                                <div class="d-flex gap-3">
                                    <i class="fa fa-circle-info text-brand mt-1"></i>
                                    <small class="text-soft">
                                        Nomor WhatsApp digunakan sebagai verifikasi agar pesanan hanya bisa dicek oleh pemiliknya.
                                    </small>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="order-tracking-content" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <strong>Data tidak ditemukan.</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>{{ session('success') }}
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                    <div class="card-body p-4 p-lg-5">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Form Pencarian
                        </span>

                        <h4 class="fw-bold text-brand-dark mb-3">Cari Pesanan</h4>

                        <p class="text-soft mb-4">
                            Gunakan kode order dan nomor WhatsApp/HP yang sama seperti saat checkout.
                        </p>

                        <form action="{{ route('order.track.check') }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-bold text-brand-dark">
                                    Kode Order <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       name="order_code"
                                       value="{{ old('order_code', $order->order_code ?? '') }}"
                                       class="form-control rounded-pill py-3 text-uppercase"
                                       placeholder="Contoh: ORD-20260510-ABC123"
                                       required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold text-brand-dark">
                                    No. WhatsApp/HP <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       name="phone"
                                       value="{{ old('phone') }}"
                                       class="form-control rounded-pill py-3"
                                       placeholder="Contoh: 08123456789"
                                       required>
                                <small class="text-soft d-block mt-2">
                                    Nomor dipakai untuk memverifikasi kepemilikan pesanan.
                                </small>
                            </div>

                            <button type="submit" class="btn btn-brand rounded-pill w-100 py-3">
                                <i class="fa fa-magnifying-glass me-2"></i>Cek Status Pesanan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                    <div class="card-body p-4">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Bantuan</span>

                        <p class="text-soft mb-3">
                            Jika kode order hilang atau nomor WhatsApp salah, hubungi admin untuk pengecekan manual.
                        </p>

                        @if($adminWhatsappUrl)
                            <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill w-100 py-3">
                                <i class="fa-brands fa-whatsapp me-2"></i>Hubungi Admin
                            </a>
                        @else
                            <a href="#footer" class="btn btn-brand-outline rounded-pill w-100 py-3">
                                <i class="fa fa-phone me-2"></i>Lihat Kontak Admin
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                @if($hasOrder)
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Status Pesanan</span>
                                    <h3 class="fw-bold text-brand-dark mb-2">{{ $order->order_code }}</h3>
                                    <p class="text-soft mb-0">Ringkasan status pembayaran, order, dan booking.</p>
                                </div>

                                <div class="d-flex flex-wrap gap-2 align-self-start">
                                    @if($receiptUrl)
                                        <a id="orderTrackReceiptButton"
                                           href="{{ $receiptUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="btn btn-brand rounded-pill {{ $receiptAvailable ? '' : 'disabled' }}">
                                            <i class="fa fa-receipt me-2"></i>Lihat Struk
                                        </a>
                                    @endif

                                    @if($adminWhatsappUrl)
                                        <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill">
                                            <i class="fa-brands fa-whatsapp me-2"></i>Admin
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">Pembayaran</small>
                                        <span id="orderTrackPaymentBadgeCard" class="badge bg-{{ $paymentBadge }} rounded-pill px-3 py-2">{{ $paymentLabel }}</span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">Status Order</small>
                                        <span class="badge bg-{{ $orderBadge }} rounded-pill px-3 py-2">{{ $orderLabel }}</span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                        <small class="text-soft d-block mb-2">Status Booking</small>
                                        <span class="badge bg-{{ $bookingBadge }} rounded-pill px-3 py-2">{{ $bookingLabel }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">Nama Customer</small>
                                        <strong class="text-brand-dark">{{ $order->user->fullname ?? '-' }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">No. WhatsApp</small>
                                        <strong class="text-brand-dark">{{ $order->user->phone ?? '-' }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">Metode Pembayaran</small>
                                        <strong class="text-brand-dark">{{ strtoupper($payment->method ?? $order->payment_method ?? '-') }}</strong>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border-cream rounded-brand p-3 h-100 bg-white">
                                        <small class="text-soft d-block">Tanggal Order</small>
                                        <strong class="text-brand-dark">{{ $formatDate($order->created_at, 'd-m-Y H:i') }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($booking)
                        <div class="card border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                            <div class="card-body p-4 p-lg-5">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Jadwal Booking</span>
                                <h3 class="fw-bold text-brand-dark mb-4">Informasi Sewa</h3>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Kode Booking</small>
                                            <strong class="text-brand-dark">{{ $booking->booking_code }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Jenis Acara</small>
                                            <strong class="text-brand-dark">{{ $booking->event_type ?? $order->jenis_acara ?? '-' }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Tanggal Acara</small>
                                            <strong class="text-brand-dark">{{ $formatDate($booking->event_date) }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Tanggal Rias</small>
                                            <strong class="text-brand-dark">{{ $formatDate($booking->makeup_date) }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Mulai Sewa</small>
                                            <strong class="text-brand-dark">{{ $formatDate($booking->rental_start) }}</strong>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="bg-cream-soft border-cream rounded-brand p-3 h-100">
                                            <small class="text-soft d-block">Selesai Sewa</small>
                                            <strong class="text-brand-dark">{{ $formatDate($booking->rental_end) }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Rincian Item</span>
                                    <h3 class="fw-bold text-brand-dark mb-2">Item dan Paket Pesanan</h3>
                                    <p class="text-soft mb-0">Detail item, varian, quantity, dan subtotal.</p>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $orderedRows->count() }} rincian
                                </span>
                            </div>

                            @if($orderedRows->count())
                                <div class="vstack gap-3 qs-stagger">
                                    @foreach($orderedRows as $row)
                                        @php
                                            $variant = $row['variant'] ?? null;
                                        @endphp

                                        <div class="card border-cream rounded-brand qs-hover-lift">
                                            <div class="card-body p-3 p-lg-4">
                                                <div class="row g-3 align-items-center">
                                                    <div class="col-md-6">
                                                        <h6 class="fw-bold text-brand-dark mb-1">{{ $row['name'] }}</h6>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <span class="badge bg-white text-brand-dark border rounded-pill">{{ $row['category'] }}</span>

                                                            @if($variant)
                                                                <span class="badge badge-soft-brand rounded-pill">
                                                                    {{ $variant->size ?? '-' }}
                                                                    @if($variant->color)
                                                                        / {{ $variant->color }}
                                                                    @endif
                                                                </span>
                                                            @else
                                                                <span class="badge bg-light text-brand-dark border rounded-pill">Tanpa varian</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="col-6 col-md-2">
                                                        <small class="text-soft d-block">Qty</small>
                                                        <strong class="text-brand-dark">{{ $row['qty'] }}</strong>
                                                    </div>

                                                    <div class="col-6 col-md-2">
                                                        <small class="text-soft d-block">Harga</small>
                                                        <strong class="text-brand-dark">{{ $formatPrice($row['unit_price']) }}</strong>
                                                    </div>

                                                    <div class="col-md-2 text-md-end">
                                                        <small class="text-soft d-block">Subtotal</small>
                                                        <strong class="text-brand">{{ $formatPrice($row['subtotal_price']) }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-warning rounded-brand mb-0">Rincian item belum tersedia.</div>
                            @endif
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">Ringkasan Pembayaran</span>
                            <h3 class="fw-bold text-brand-dark mb-4">Total Transaksi</h3>

                            <div class="bg-cream-soft border-cream rounded-brand p-4">
                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-soft">Subtotal</span>
                                    <strong class="text-brand-dark">{{ $formatPrice($order->subtotal) }}</strong>
                                </div>

                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-soft">Pajak</span>
                                    <strong class="text-brand-dark">{{ $formatPrice($order->tax) }}</strong>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-brand-dark">Grand Total</strong>
                                    <strong class="fs-4 text-brand">{{ $formatPrice($order->grand_total) }}</strong>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mt-4">
                                @if($receiptUrl)
                                    <a id="orderTrackReceiptButtonBottom"
                                       href="{{ $receiptUrl }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-brand rounded-pill px-4 py-3 {{ $receiptAvailable ? '' : 'disabled' }}">
                                        <i class="fa fa-receipt me-2"></i>Lihat Struk
                                    </a>
                                @endif

                                <a href="{{ route('order.track.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-rotate-left me-2"></i>Cek Order Lain
                                </a>
                            </div>

                            @if(!$receiptAvailable)
                                <small class="text-soft d-block mt-3">
                                    Tombol struk aktif setelah pembayaran berstatus lunas/berhasil.
                                </small>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body text-center p-5">
                            <div class="empty-icon mb-3">
                                <i class="fa fa-clipboard-list"></i>
                            </div>

                            <h3 class="fw-bold text-brand-dark mb-2">Belum Ada Pesanan yang Dicek</h3>

                            <p class="text-soft mx-auto max-w-760 mb-4">
                                Isi form di samping dengan kode order dan nomor WhatsApp/HP untuk melihat status pesanan Anda.
                            </p>

                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill px-4 py-3">
                                    <i class="fa fa-shirt me-2"></i>Lihat Katalog
                                </a>

                                <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-gift me-2"></i>Cari Paket
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
@if($hasOrder && $payment && $paymentStatus !== 'paid')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusUrl = @json(route('checkout.payment.status', $order->order_code));
    const receiptUrl = @json($receiptUrl);
    const paymentBadges = [
        document.getElementById('orderTrackPaymentBadge'),
        document.getElementById('orderTrackPaymentBadgeCard')
    ].filter(Boolean);
    const statusUpdated = document.getElementById('orderTrackStatusUpdated');
    const receiptButtons = [
        document.getElementById('orderTrackReceiptButton'),
        document.getElementById('orderTrackReceiptButtonBottom')
    ].filter(Boolean);

    let isPaid = false;

    function updatePaymentStatus(data) {
        paymentBadges.forEach(function (badge) {
            badge.className = 'badge bg-' + data.payment_status_class + ' rounded-pill px-3 py-2';
            badge.textContent = data.payment_status_label;
        });

        if (statusUpdated) {
            statusUpdated.textContent = 'Status terakhir dicek: ' + data.checked_at;
        }

        if (data.is_paid) {
            isPaid = true;

            receiptButtons.forEach(function (button) {
                button.classList.remove('disabled');
                button.href = data.receipt_url || receiptUrl;
            });
        }
    }

    function checkStatus() {
        if (isPaid) {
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
            .then(updatePaymentStatus)
            .catch(function () {});
    }

    checkStatus();
    setInterval(checkStatus, 7000);
});
</script>
@endif
@endsection
