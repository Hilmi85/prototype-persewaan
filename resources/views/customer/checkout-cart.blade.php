@extends('customer.layouts.master')

@section('title', 'Checkout Keranjang - Quin Salon')

@section('content')
@php
    $cartItems = collect($cartItems ?? []);
    $rentalDates = $rentalDates ?? session('rental_dates');
    $contact = $contact ?? null;

    $rentalStartValue = old('rental_start', $rentalDates['rental_start'] ?? '');
    $rentalEndValue = old('rental_end', $rentalDates['rental_end'] ?? '');
    $eventDateValue = old('event_date', $rentalStartValue);
    $makeupDateValue = old('makeup_date');

    $rentalTermsService = app(\App\Services\RentalTermsService::class);
    $rentalTerms = $rentalTermsService->rules();

    $todayDate = now()->toDateString();

    $totalQuantity = $cartItems->sum(function ($cartItem) {
        return max(1, (int) ($cartItem['quantity'] ?? 1));
    });

    $formatPrice = function ($value) {
        return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
    };
@endphp

<section class="container-fluid customer-hero position-relative overflow-hidden">
    <div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>

    <div class="container position-relative">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="qs-reveal">
                    <span class="badge badge-glass rounded-pill px-4 py-2 mb-3">
                        <i class="fa fa-credit-card me-2"></i>Quin Salon • Checkout
                    </span>

                    <h1 class="hero-title text-white fw-bold mb-4">
                        Lengkapi Data Pesanan
                    </h1>

                    <p class="hero-copy text-white-soft mb-4">
                        Isi data customer, jadwal acara, jadwal sewa, dan metode pembayaran sebelum pesanan diproses.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="#checkout-cart-form" class="btn btn-brand rounded-pill px-4 py-3">
                            <i class="fa fa-arrow-down me-2"></i>Isi Checkout
                        </a>

                        <a href="{{ route('cart.index') }}" class="btn btn-ghost-light rounded-pill px-4 py-3">
                            <i class="fa fa-cart-shopping me-2"></i>Kembali ke Keranjang
                        </a>

                        <a href="{{ route('catalog') }}" class="btn btn-cream rounded-pill px-4 py-3">
                            <i class="fa fa-shirt me-2"></i>Tambah Item
                        </a>
                    </div>

                    <div class="row g-3 qs-stagger">
                        <div class="col-6 col-md-4">
                            <div class="qs-glass rounded-brand p-3 h-100">
                                <div class="h2 fw-bold text-white mb-1">
                                    <span data-count-to="{{ $cartItems->count() }}">0</span>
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
                                    <span data-count-to="4">0</span>
                                </div>
                                <small class="text-white-muted">Tahap checkout</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal qs-hover-lift">
                    <div class="card-body p-4 p-lg-5 bg-white">
                        <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                            Total Pembayaran
                        </span>

                        <div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">
                            <small class="text-white-muted d-block mb-1">Grand total</small>
                            <div class="display-6 fw-bold mb-0">
                                {{ $formatPrice($subtotal ?? 0) }}
                            </div>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">1</span>
                            <p class="text-soft small mb-0">Isi data pemesan dan kontak aktif.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">2</span>
                            <p class="text-soft small mb-0">Pastikan tanggal acara berada dalam rentang sewa.</p>
                        </div>

                        <div class="d-flex gap-3 mb-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">3</span>
                            <p class="text-soft small mb-0">Pilih metode pembayaran tunai atau QRIS.</p>
                        </div>

                        <div class="d-flex gap-3">
                            <span class="badge bg-brand rounded-pill align-self-start px-3 py-2">4</span>
                            <p class="text-soft small mb-0">Setujui aturan sewa sebelum membuat pesanan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>
</section>

<section id="checkout-cart-form" class="container-fluid py-5 section-cream">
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

        <form action="{{ route('checkout.cart.store') }}" method="POST">
            @csrf

            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Data Customer
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Informasi Pemesan
                            </h3>

                            <p class="text-soft mb-4">
                                Data ini digunakan untuk konfirmasi pesanan dan pengecekan status pesanan.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="fullname"
                                           value="{{ old('fullname') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Masukkan nama lengkap"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        No. WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="phone"
                                           value="{{ old('phone') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Contoh: 08123456789"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Email
                                    </label>
                                    <input type="email"
                                           name="email"
                                           value="{{ old('email') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="nama@email.com">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Gender Customer
                                    </label>
                                    <select name="gender" class="form-select rounded-pill py-3">
                                        <option value="">Pilih gender</option>
                                        <option value="Laki-laki" {{ old('gender') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="Perempuan" {{ old('gender') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                        <option value="Unisex" {{ old('gender') == 'Unisex' ? 'selected' : '' }}>Unisex</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Alamat
                                    </label>
                                    <textarea name="address"
                                              class="form-control rounded-brand"
                                              rows="3"
                                              placeholder="Alamat lengkap customer">{{ old('address') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Detail Acara
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-2">
                                Jadwal & Kebutuhan
                            </h3>

                            <p class="text-soft mb-4">
                                Tanggal acara harus berada di dalam rentang tanggal sewa agar booking valid.
                            </p>

                            @if($rentalDates)
                                <div class="alert alert-success rounded-brand">
                                    <i class="fa fa-circle-check me-2"></i>
                                    Tanggal dari keranjang:
                                    {{ \Carbon\Carbon::parse($rentalDates['rental_start'])->format('d-m-Y') }}
                                    sampai
                                    {{ \Carbon\Carbon::parse($rentalDates['rental_end'])->format('d-m-Y') }}.
                                </div>
                            @else
                                <div class="alert alert-warning rounded-brand">
                                    <i class="fa fa-triangle-exclamation me-2"></i>
                                    Tanggal sewa belum ditemukan. Silakan kembali ke keranjang untuk mengatur tanggal.
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Jenis Acara
                                    </label>
                                    <input type="text"
                                           name="jenis_acara"
                                           value="{{ old('jenis_acara') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Contoh: Pernikahan, Wisuda">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Kategori Adat
                                    </label>
                                    <input type="text"
                                           name="kategori_adat"
                                           value="{{ old('kategori_adat') }}"
                                           class="form-control rounded-pill py-3"
                                           placeholder="Contoh: Jawa, Sunda, Bali">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Budget
                                    </label>
                                    <select name="budget" class="form-select rounded-pill py-3">
                                        <option value="">Pilih budget</option>
                                        <option value="Rendah" {{ old('budget') == 'Rendah' ? 'selected' : '' }}>Rendah</option>
                                        <option value="Sedang" {{ old('budget') == 'Sedang' ? 'selected' : '' }}>Sedang</option>
                                        <option value="Tinggi" {{ old('budget') == 'Tinggi' ? 'selected' : '' }}>Tinggi</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Butuh Rias? <span class="text-danger">*</span>
                                    </label>
                                    <select name="butuh_rias" class="form-select rounded-pill py-3" required>
                                        <option value="1" {{ old('butuh_rias', '1') == '1' ? 'selected' : '' }}>Ya</option>
                                        <option value="0" {{ old('butuh_rias') == '0' ? 'selected' : '' }}>Tidak</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Tanggal Acara <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="event_date"
                                           value="{{ $eventDateValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Tanggal Makeup
                                    </label>
                                    <input type="date"
                                           name="makeup_date"
                                           value="{{ $makeupDateValue }}"
                                           min="{{ $todayDate }}"
                                           class="form-control rounded-pill py-3">
                                </div>

                                <div class="col-md-6">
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

                                <div class="col-md-6">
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

                                <div class="col-12">
                                    <label class="form-label fw-bold text-brand-dark">
                                        Catatan
                                    </label>
                                    <textarea name="notes"
                                              class="form-control rounded-brand"
                                              rows="3"
                                              placeholder="Catatan tambahan untuk admin">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 rounded-brand shadow-brand-lg qs-reveal">
                        <div class="card-body p-4 p-lg-5">
                            <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                Pembayaran & Aturan
                            </span>

                            <h3 class="fw-bold text-brand-dark mb-3">
                                Metode Pembayaran
                            </h3>

                            <div class="mb-4">
                                <label class="form-label fw-bold text-brand-dark">
                                    Pembayaran <span class="text-danger">*</span>
                                </label>
                                <select name="payment_method" class="form-select rounded-pill py-3" required>
                                    <option value="tunai" {{ old('payment_method', 'tunai') == 'tunai' ? 'selected' : '' }}>Tunai</option>
                                    <option value="qris" {{ old('payment_method') == 'qris' ? 'selected' : '' }}>QRIS</option>
                                </select>
                            </div>

                            <div class="accordion mb-4" id="rentalTermsAccordionCart">
                                @foreach($rentalTerms as $index => $term)
                                    <div class="accordion-item border-cream rounded-brand overflow-hidden mb-3">
                                        <h2 class="accordion-header" id="rentalTermCartHeading{{ $index }}">
                                            <button class="accordion-button {{ $index === 0 ? '' : 'collapsed' }}"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rentalTermCartCollapse{{ $index }}"
                                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                                    aria-controls="rentalTermCartCollapse{{ $index }}">
                                                {{ $term['title'] ?? 'Aturan Sewa' }}
                                            </button>
                                        </h2>

                                        <div id="rentalTermCartCollapse{{ $index }}"
                                             class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                             aria-labelledby="rentalTermCartHeading{{ $index }}"
                                             data-bs-parent="#rentalTermsAccordionCart">
                                            <div class="accordion-body text-soft small">
                                                {{ $term['description'] ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="agree_terms"
                                       value="1"
                                       id="agreeTermsCart"
                                       {{ old('agree_terms') ? 'checked' : '' }}
                                       required>

                                <label class="form-check-label" for="agreeTermsCart">
                                    Saya menyetujui aturan sewa dan ketentuan pembayaran Quin Salon.
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="position-sticky" style="top: 100px;">
                        <div class="card border-0 rounded-brand shadow-brand-lg mb-4 qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Ringkasan Pesanan
                                </span>

                                <h4 class="fw-bold text-brand-dark mb-3">
                                    Item Checkout
                                </h4>

                                <div class="vstack gap-3 mb-4">
                                    @foreach($cartItems as $cartItem)
                                        @php
                                            $item = $cartItem['item'];
                                            $variant = $cartItem['variant'] ?? null;
                                            $itemImage = $item->img ? asset('img_item_upload/' . $item->img) : asset('img_item_upload/default.jpg');
                                        @endphp

                                        <div class="bg-cream-soft border-cream rounded-brand p-3">
                                            <div class="d-flex gap-3">
                                                <div class="rounded-brand overflow-hidden bg-white flex-shrink-0">
                                                    <img src="{{ $itemImage }}"
                                                         alt="{{ $item->name }}"
                                                         width="64"
                                                         height="64"
                                                         class="object-fit-cover"
                                                         onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                                </div>

                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between gap-2">
                                                        <h6 class="fw-bold text-brand-dark mb-1">
                                                            {{ $item->name }}
                                                        </h6>

                                                        <strong class="text-brand">
                                                            {{ $formatPrice($cartItem['total_price'] ?? 0) }}
                                                        </strong>
                                                    </div>

                                                    <small class="text-soft d-block">
                                                        Qty {{ $cartItem['quantity'] }} × {{ $formatPrice($cartItem['price'] ?? 0) }}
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
                                                        <small class="text-soft d-block">
                                                            Tanpa varian
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="bg-white border-cream rounded-brand p-3 mb-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-soft">Subtotal</span>
                                        <strong class="text-brand-dark">
                                            {{ $formatPrice($subtotal ?? 0) }}
                                        </strong>
                                    </div>

                                    <div class="d-flex justify-content-between">
                                        <span class="text-soft">Pajak</span>
                                        <strong class="text-brand-dark">
                                            Rp0
                                        </strong>
                                    </div>

                                    <hr>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong class="text-brand-dark">Total</strong>
                                        <strong class="fs-4 text-brand">
                                            {{ $formatPrice($subtotal ?? 0) }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="alert alert-warning border-0 rounded-brand mb-4">
                                    <small>
                                        Setelah pesanan dibuat, sistem akan mengecek ulang stok, menyimpan persetujuan aturan sewa,
                                        lalu membuat data order, booking, dan pembayaran.
                                    </small>
                                </div>

                                <button type="submit" class="btn btn-brand rounded-pill w-100 py-3">
                                    <i class="fa fa-check-circle me-2"></i>Buat Pesanan
                                </button>

                                <a href="{{ route('cart.index') }}" class="btn btn-brand-outline rounded-pill w-100 py-3 mt-2">
                                    <i class="fa fa-arrow-left me-2"></i>Kembali ke Keranjang
                                </a>

                                @if($contact)
                                    <div class="alert bg-cream-soft border-cream rounded-brand mt-4 mb-0 text-center">
                                        <small class="text-soft">
                                            Butuh bantuan?
                                            <a href="{{ $contact->whatsapp_url }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="fw-bold text-brand text-decoration-none">
                                                Hubungi {{ $contact->contact_name }}
                                            </a>
                                        </small>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="card border-0 rounded-brand shadow-brand qs-reveal">
                            <div class="card-body p-4">
                                <span class="badge badge-soft-brand rounded-pill px-3 py-2 mb-3">
                                    Jadwal Aktif
                                </span>

                                <div class="d-flex justify-content-between gap-3 mb-3">
                                    <span class="text-soft">Tanggal acara</span>
                                    <strong class="text-brand-dark" id="checkoutEventPreview">
                                        {{ $eventDateValue ?: '-' }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3 mb-3">
                                    <span class="text-soft">Mulai sewa</span>
                                    <strong class="text-brand-dark" id="checkoutStartPreview">
                                        {{ $rentalStartValue ?: '-' }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between gap-3">
                                    <span class="text-soft">Selesai sewa</span>
                                    <strong class="text-brand-dark" id="checkoutEndPreview">
                                        {{ $rentalEndValue ?: '-' }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const eventDateInput = document.querySelector('input[name="event_date"]');
    const rentalStartInput = document.querySelector('input[name="rental_start"]');
    const rentalEndInput = document.querySelector('input[name="rental_end"]');
    const makeupDateInput = document.querySelector('input[name="makeup_date"]');

    const eventPreview = document.getElementById('checkoutEventPreview');
    const startPreview = document.getElementById('checkoutStartPreview');
    const endPreview = document.getElementById('checkoutEndPreview');

    function setPreview(element, value) {
        if (element) {
            element.textContent = value || '-';
        }
    }

    function syncCheckoutDates() {
        if (rentalStartInput && eventDateInput && rentalStartInput.value) {
            eventDateInput.min = rentalStartInput.value;

            if (eventDateInput.value && eventDateInput.value < rentalStartInput.value) {
                eventDateInput.value = rentalStartInput.value;
            }
        }

        if (eventDateInput && rentalEndInput && eventDateInput.value) {
            rentalEndInput.min = eventDateInput.value;

            if (rentalEndInput.value && rentalEndInput.value < eventDateInput.value) {
                rentalEndInput.value = eventDateInput.value;
            }
        }

        if (rentalStartInput && rentalEndInput && rentalStartInput.value) {
            rentalEndInput.min = rentalStartInput.value;

            if (rentalEndInput.value && rentalEndInput.value < rentalStartInput.value) {
                rentalEndInput.value = rentalStartInput.value;
            }
        }

        if (eventDateInput && makeupDateInput && eventDateInput.value) {
            makeupDateInput.max = eventDateInput.value;

            if (makeupDateInput.value && makeupDateInput.value > eventDateInput.value) {
                makeupDateInput.value = eventDateInput.value;
            }
        }

        setPreview(eventPreview, eventDateInput ? eventDateInput.value : '');
        setPreview(startPreview, rentalStartInput ? rentalStartInput.value : '');
        setPreview(endPreview, rentalEndInput ? rentalEndInput.value : '');
    }

    [eventDateInput, rentalStartInput, rentalEndInput, makeupDateInput].forEach(function (input) {
        if (input) {
            input.addEventListener('change', syncCheckoutDates);
            input.addEventListener('input', syncCheckoutDates);
        }
    });

    syncCheckoutDates();
});
</script>
@endsection
