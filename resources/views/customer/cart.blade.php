@extends('customer.layouts.master')

@section('title', 'Keranjang - Quin Salon')

@section('content')
@php
    $cartCollection = collect($cartItems ?? []);
    $rentalDates = $rentalDates ?? session('rental_dates');
    $rentalStartValue = old('rental_start', $rentalDates['rental_start'] ?? '');
    $rentalEndValue = old('rental_end', $rentalDates['rental_end'] ?? '');
    $warningMessage = $warning ?? session('warning');
    $todayDate = now()->toDateString();
    $hasRentalItems = $hasRentalItems ?? $cartCollection->contains(
        fn ($cartItem) => !($cartItem['is_service'] ?? false)
    );
    $hasServiceItems = $hasServiceItems ?? $cartCollection->contains(
        fn ($cartItem) => (bool) ($cartItem['is_service'] ?? false)
    );

    $totalQuantity = $cartCollection->sum(function ($cartItem) {
        return max(1, (int) ($cartItem['quantity'] ?? 1));
    });

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $formatDate = function ($value) {
        return $value ? \Carbon\Carbon::parse($value)->format('d-m-Y') : '-';
    };
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-cart-shopping me-2"></i>Quin Salon • Keranjang
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Cek Keranjang Sebelum Checkout
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Pastikan item, jumlah, serta jadwal sewa atau jasa rias sudah sesuai sebelum pesanan dibuat.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#cart-content" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Lihat Keranjang
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Tambah Pakaian
                        </a>

                        <a href="{{ route('accessories.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-crown me-2"></i>Tambah Aksesoris
                        </a>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-gift me-2"></i>Cari Paket
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $cartCollection->count() }}">0</span>
                                </div>
                                <small class="text-white-muted">Jenis item</small>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $totalQuantity }}">0</span>
                                </div>
                                <small class="text-white-muted">Total qty</small>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ ($rentalDates || $hasServiceItems) ? 1 : 0 }}">0</span>
                                </div>
                                <small class="text-white-muted">Jadwal pesanan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Ringkasan Keranjang
                        </span>

                        <h3 class="fw-bold text-brand-dark mb-3">
                            Total Pesanan
                        </h3>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">Subtotal keranjang</small>
                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($subtotal ?? 0) }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Jenis item</span>
                            <strong class="text-brand-dark">{{ $cartCollection->count() }}</strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                            <span class="text-soft">Total quantity</span>
                            <strong class="text-brand-dark">{{ $totalQuantity }}</strong>
                        </div>

                        <div class="d-flex justify-content-between gap-3 py-3">
                            <span class="text-soft">
                                {{ $hasRentalItems ? 'Tanggal sewa' : 'Jadwal jasa rias' }}
                            </span>
                            <strong class="{{ (!$hasRentalItems || $rentalDates) ? 'text-success' : 'text-warning' }}">
                                {{ (!$hasRentalItems || $rentalDates) ? 'Sudah dipilih' : 'Belum dipilih' }}
                            </strong>
                        </div>

                        @if($cartCollection->count())
                            @if(! $hasRentalItems || $rentalDates)
                                <a href="{{ route('checkout.cart.show') }}" class="btn btn-brand rounded-pill w-100 py-3 mt-3">
                                    <i class="fa fa-credit-card me-2"></i>Lanjut Checkout
                                </a>
                            @else
                                <a href="#tanggal-sewa" class="btn btn-brand-outline rounded-pill w-100 py-3 mt-3">
                                    <i class="fa fa-calendar-days me-2"></i>Pilih Tanggal Dulu
                                </a>
                            @endif
                        @else
                            <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill w-100 py-3 mt-3">
                                <i class="fa fa-shirt me-2"></i>Mulai Belanja
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="cart-content" class="container-fluid py-5 section-cream">
    <div class="container py-lg-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-circle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <strong>
                    <i class="fa fa-triangle-exclamation me-2"></i>Data belum valid.
                </strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($warningMessage))
            <div class="alert alert-warning alert-dismissible fade show border-0 rounded-brand shadow-brand mb-4 qs-reveal">
                <i class="fa fa-triangle-exclamation me-2"></i>{{ $warningMessage }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if($cartCollection->count())
            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                                <div>
                                    <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                        Daftar Item
                                    </span>

                                    <h2 class="fw-bold text-brand-dark mb-2">
                                        Item di Keranjang
                                    </h2>

                                    <p class="text-soft mb-0">
                                        Ubah quantity jika diperlukan. Sistem akan menyimpan perubahan quantity secara otomatis.
                                    </p>
                                </div>

                                <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">
                                    {{ $cartCollection->count() }} item
                                </span>
                            </div>

                            <div class="vstack gap-3 qs-stagger">
                                @foreach($cartCollection as $cartItem)
                                    @php
                                        $item = $cartItem['item'];
                                        $variant = $cartItem['variant'] ?? null;
                                        $quantity = max(1, (int) ($cartItem['quantity'] ?? 1));
                                        $maxQuantity = $cartItem['max_quantity'] ?? null;
                                        $itemImage = $item->img ? asset('img_item_upload/' . $item->img) : asset('img_item_upload/default.jpg');

                                        $typeLabel = \App\Support\ItemOptions::label($item->item_type);
                                        $typeIcon = \App\Support\ItemOptions::icon($item->item_type);
                                        $isService = (bool) ($cartItem['is_service'] ?? false);
                                        $pricingType = $cartItem['pricing_type'] ?? null;
                                    @endphp

                                    <div class="cart-item-card rounded-brand border-cream bg-white p-3 p-md-4">
                                        <div class="row g-3 align-items-center">
                                            <div class="col-md-2">
                                                <div class="ratio ratio-1x1 rounded-brand overflow-hidden bg-cream-soft">
                                                    <img src="{{ $itemImage }}"
                                                         alt="{{ $item->name }}"
                                                         class="w-100 h-100 object-fit-cover"
                                                         onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                </div>
                                            </div>

                                            <div class="col-md-5">
                                                <div class="d-flex flex-wrap gap-2 mb-2">
                                                    <span class="catalog-chip">
                                                        <i class="fa {{ $typeIcon }} me-1"></i>{{ $typeLabel }}
                                                    </span>

                                                    @if($isService)
                                                        Jadwal:
                                                        {{ $formatDate($cartItem['service_date'] ?? null) }}
                                                        pukul {{ $cartItem['service_time'] ?? '-' }}
                                                        <span class="d-block">
                                                            {{ \App\Support\MakeupServiceOptions::locationLabel($cartItem['service_location_type'] ?? null) }}
                                                        </span>
                                                        @if(!empty($cartItem['service_location_address']))
                                                            <span class="d-block">
                                                                {{ $cartItem['service_location_address'] }}
                                                            </span>
                                                        @endif
                                                    @elseif($variant)
                                                        <span class="catalog-chip catalog-chip-primary">
                                                            Varian
                                                        </span>
                                                    @else
                                                        <span class="catalog-chip catalog-chip-success">
                                                            Tanpa Varian
                                                        </span>
                                                    @endif
                                                </div>

                                                <h5 class="fw-bold text-brand-dark mb-1">
                                                    {{ $item->name }}
                                                </h5>

                                                <div class="text-soft small">
                                                    @if($variant)
                                                        Ukuran: {{ $variant->size ?? '-' }}
                                                        @if($variant->color)
                                                            / Warna: {{ $variant->color }}
                                                        @endif
                                                    @else
                                                        Layanan atau item tanpa pilihan varian.
                                                    @endif
                                                </div>

                                                <div class="text-soft small mt-1">
                                                    {{ $isService
                                                        ? \App\Support\MakeupServiceOptions::pricingLabel($pricingType)
                                                        : 'Harga sewa per 3 hari' }}:
                                                    <strong class="text-brand-dark">
                                                        {{ $formatPrice($cartItem['price'] ?? 0) }}
                                                    </strong>
                                                </div>
                                            </div>

                                            <div class="col-md-3">
                                                <form action="{{ route('cart.update', $cartItem['key']) }}"
                                                      method="POST"
                                                      class="cart-auto-update-form mb-2">
                                                    @csrf

                                                    <label class="form-label small fw-semibold text-brand-dark">
                                                        {{ $isService ? 'Jumlah Orang' : 'Quantity' }}
                                                    </label>

                                                    <div class="input-group">
                                                        <button type="button" class="btn btn-brand-outline cart-qty-minus rounded-start-pill">
                                                            <i class="fa fa-minus"></i>
                                                        </button>

                                                        <input type="number"
                                                               name="quantity"
                                                               min="1"
                                                               @if($maxQuantity)
                                                                   max="{{ $maxQuantity }}"
                                                               @endif
                                                               value="{{ $quantity }}"
                                                               data-original-value="{{ $quantity }}"
                                                               class="form-control text-center cart-qty-input">

                                                        <button type="button" class="btn btn-brand-outline cart-qty-plus rounded-end-pill">
                                                            <i class="fa fa-plus"></i>
                                                        </button>
                                                    </div>

                                                    <small class="cart-qty-status text-soft d-block mt-2">
                                                        @if($maxQuantity)
                                                            Maks. {{ $maxQuantity }} {{ $isService ? 'orang pada slot ini' : 'tersedia' }}
                                                        @else
                                                            Qty siap diperbarui
                                                        @endif
                                                    </small>
                                                </form>
                                            </div>

                                            <div class="col-md-2 text-md-end">
                                                <div class="fw-bold text-brand mb-3">
                                                    {{ $formatPrice($cartItem['total_price'] ?? 0) }}
                                                    <small class="text-soft fw-normal d-block mt-1">
                                                        @if($isService)
                                                            @if($pricingType === \App\Support\MakeupServiceOptions::PRICING_PER_SESSION)
                                                                1 sesi untuk {{ $quantity }} orang
                                                            @else
                                                                {{ $formatPrice($cartItem['price'] ?? 0) }}
                                                                × {{ $quantity }} orang
                                                            @endif
                                                        @else
                                                            {{ $formatPrice($cartItem['price'] ?? 0) }}
                                                            × {{ $quantity }}
                                                            × {{ $cartItem['rental_periods'] ?? 1 }} periode
                                                            <span class="d-block">
                                                                {{ $cartItem['rental_days'] ?? 1 }} hari sewa;
                                                                maksimal 3 hari per periode
                                                            </span>
                                                        @endif
                                                    </small>
                                                </div>

                                                <form action="{{ route('cart.remove', $cartItem['key']) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Hapus item ini dari keranjang?')">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                        <i class="fa fa-trash me-1"></i>Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mt-4">
                                <a href="{{ route('catalog') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                                    <i class="fa fa-plus me-2"></i>Tambah Item Lain
                                </a>

                                <form action="{{ route('cart.clear') }}"
                                      method="POST"
                                      onsubmit="return confirm('Kosongkan semua item di keranjang?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger rounded-pill px-4 py-3">
                                        <i class="fa fa-trash me-2"></i>Kosongkan Keranjang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    @if($hasRentalItems)
                    <div id="tanggal-sewa" class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Tanggal Sewa
                            </span>

                            <h4 class="fw-bold text-brand-dark mb-3">
                                Atur Jadwal Sewa
                            </h4>

                            @if($rentalDates)
                                <div class="alert alert-success rounded-brand">
                                    <strong class="d-block mb-1">
                                        <i class="fa fa-circle-check me-2"></i>Tanggal aktif
                                    </strong>
                                    <span class="small">
                                        {{ $formatDate($rentalDates['rental_start'] ?? null) }}
                                        sampai
                                        {{ $formatDate($rentalDates['rental_end'] ?? null) }}
                                    </span>
                                </div>
                            @else
                                <div class="alert alert-warning rounded-brand">
                                    <strong class="d-block mb-1">
                                        <i class="fa fa-calendar-days me-2"></i>Tanggal belum dipilih
                                    </strong>
                                    <span class="small">
                                        Isi tanggal terlebih dahulu agar bisa lanjut checkout.
                                    </span>
                                </div>
                            @endif

                            <form action="{{ route('cart.updateDates') }}" method="POST">
                                @csrf

                                <div class="mb-3">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Mulai Sewa <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="rental_start"
                                           value="{{ $rentalStartValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Selesai Sewa <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="rental_end"
                                           value="{{ $rentalEndValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <button type="submit" class="btn btn-brand-outline rounded-pill w-100 py-3">
                                    <i class="fa fa-calendar-check me-2"></i>Update Tanggal
                                </button>
                            </form>
                        </div>
                    </div>
                    @elseif($hasServiceItems)
                        <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Jadwal Jasa Rias
                                </span>
                                <h4 class="fw-bold text-brand-dark mb-2">
                                    Tidak Memerlukan Rentang Sewa
                                </h4>
                                <p class="text-soft mb-0">
                                    Jadwal tanggal dan jam rias tersimpan pada masing-masing layanan di keranjang.
                                </p>
                            </div>
                        </div>
                    @endif

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Ringkasan
                            </span>

                            <h4 class="fw-bold text-brand-dark mb-4">
                                Total Keranjang
                            </h4>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-soft">Jenis Item</span>
                                <strong class="text-brand-dark">{{ $cartCollection->count() }} item</strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-soft">Total Qty</span>
                                <strong class="text-brand-dark">{{ $totalQuantity }}</strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-soft">Subtotal</span>
                                <strong class="text-brand-dark">{{ $formatPrice($subtotal ?? 0) }}</strong>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="fw-bold text-brand-dark">Total</span>
                                <strong class="fs-4 text-brand">
                                    {{ $formatPrice($subtotal ?? 0) }}
                                </strong>
                            </div>

                            <div class="d-grid gap-2">
                                @if(! $hasRentalItems || $rentalDates)
                                    <a href="{{ route('checkout.cart.show') }}" class="btn btn-brand rounded-pill py-3">
                                        <i class="fa fa-credit-card me-2"></i>Lanjut Checkout
                                    </a>
                                @else
                                    <a href="#tanggal-sewa" class="btn btn-secondary rounded-pill py-3">
                                        <i class="fa fa-calendar me-2"></i>Pilih Tanggal Dulu
                                    </a>
                                @endif
                            </div>

                            <small class="text-soft d-block mt-3">
                                Sistem mengecek ulang
                                {{ $hasRentalItems ? 'stok berdasarkan tanggal sewa' : 'kapasitas slot jasa rias' }}
                                saat checkout dibuat.
                            </small>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                        <div class="card-body p-4">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Info Checkout
                            </span>

                            <ol class="text-soft mb-0 ps-3">
                                <li>Periksa item, layanan, dan varian.</li>
                                <li>
                                    Pastikan {{ $hasRentalItems ? 'tanggal sewa barang' : 'tanggal serta jam jasa rias' }} sudah benar.
                                </li>
                                <li>Ubah jumlah jika diperlukan.</li>
                                <li>Lanjut checkout dan pilih pembayaran.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                <div class="card-body text-center p-5">
                    <div class="empty-icon mb-3">
                        <i class="fa fa-cart-shopping"></i>
                    </div>

                    <h3 class="fw-bold text-brand-dark mb-2">
                        Keranjang Masih Kosong
                    </h3>

                    <p class="text-soft mx-auto max-w-760 mb-4">
                        Silakan pilih item dari katalog, aksesoris, jasa rias, atau gunakan fitur rekomendasi paket.
                    </p>

                    <div class="d-flex justify-content-center flex-wrap gap-2">
                        <a href="{{ route('catalog') }}" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Ke Katalog
                        </a>

                        <a href="{{ route('accessories.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                            <i class="fa fa-crown me-2"></i>Aksesoris
                        </a>

                        <a href="{{ route('rias.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                            <i class="fa fa-wand-magic-sparkles me-2"></i>Jasa Rias
                        </a>

                        <a href="{{ route('recommendation.index') }}" class="btn btn-brand-outline rounded-pill px-4 py-3">
                            <i class="fa fa-gift me-2"></i>Cari Rekomendasi
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('.cart-auto-update-form');
    const timers = new WeakMap();

    function normalizeQuantity(input) {
        let value = parseInt(input.value, 10);
        const min = parseInt(input.getAttribute('min') || '1', 10);
        const maxAttr = input.getAttribute('max');
        const max = maxAttr ? parseInt(maxAttr, 10) : null;

        if (Number.isNaN(value) || value < min) {
            value = min;
        }

        if (max !== null && value > max) {
            value = max;
        }

        input.value = value;
        return value;
    }

    function setStatus(form, message, type) {
        const status = form.querySelector('.cart-qty-status');

        if (!status) {
            return;
        }

        status.textContent = message;
        status.classList.remove('text-soft', 'text-muted', 'text-success', 'text-danger', 'text-warning');

        if (type === 'success') {
            status.classList.add('text-success');
        } else if (type === 'danger') {
            status.classList.add('text-danger');
        } else if (type === 'warning') {
            status.classList.add('text-warning');
        } else if (type === 'muted') {
            status.classList.add('text-muted');
        } else {
            status.classList.add('text-soft');
        }
    }

    function scheduleSubmit(form, delay = 700) {
        const input = form.querySelector('.cart-qty-input');

        if (!input) {
            return;
        }

        const newValue = normalizeQuantity(input);
        const oldValue = parseInt(input.dataset.originalValue || '1', 10);

        if (newValue === oldValue) {
            setStatus(form, 'Qty belum berubah', 'muted');
            return;
        }

        if (timers.has(form)) {
            clearTimeout(timers.get(form));
        }

        setStatus(form, 'Menyimpan perubahan...', 'warning');

        const timer = setTimeout(function () {
            input.dataset.originalValue = newValue;
            form.submit();
        }, delay);

        timers.set(form, timer);
    }

    forms.forEach(function (form) {
        const input = form.querySelector('.cart-qty-input');
        const minusButton = form.querySelector('.cart-qty-minus');
        const plusButton = form.querySelector('.cart-qty-plus');

        if (!input) {
            return;
        }

        input.addEventListener('input', function () {
            scheduleSubmit(form, 900);
        });

        input.addEventListener('change', function () {
            scheduleSubmit(form, 350);
        });

        input.addEventListener('blur', function () {
            scheduleSubmit(form, 250);
        });

        if (minusButton) {
            minusButton.addEventListener('click', function () {
                const currentValue = normalizeQuantity(input);
                const min = parseInt(input.getAttribute('min') || '1', 10);

                if (currentValue <= min) {
                    setStatus(form, 'Jumlah minimal 1', 'danger');
                    input.value = min;
                    return;
                }

                input.value = currentValue - 1;
                scheduleSubmit(form, 250);
            });
        }

        if (plusButton) {
            plusButton.addEventListener('click', function () {
                const currentValue = normalizeQuantity(input);
                const maxAttr = input.getAttribute('max');
                const max = maxAttr ? parseInt(maxAttr, 10) : null;

                if (max !== null && currentValue >= max) {
                    setStatus(form, 'Jumlah melebihi stok tersedia', 'danger');
                    input.value = max;
                    return;
                }

                input.value = currentValue + 1;
                scheduleSubmit(form, 250);
            });
        }
    });
});
</script>
@endsection
