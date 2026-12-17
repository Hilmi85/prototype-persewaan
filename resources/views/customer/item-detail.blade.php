@extends('customer.layouts.master')

@section('title', $item->name . ' - Quin Salon')

@section('content')

@php

$isService = \App\Support\ItemOptions::isService($item->item_type);


$variants = $isService
    ? collect()
    : $item->itemVariants->where('is_active', true);


$availableVariants = $variants
    ->where('available_stock', '>', 0);


$hasVariants = $availableVariants->count() > 0;

$pricingService = app(\App\Services\RentalPricingService::class);


$startingPrice = $pricingService->itemStartingPrice($item);


$servicePricingType = \App\Support\MakeupServiceOptions::canonicalPricingType(
    $item->service_pricing_type
);


$canOrder =
    $hasVariants
    || $isService;


$formatPrice = function ($value) {

    return 'Rp'
        . number_format(
            (float) ($value ?? 0),
            0,
            ',',
            '.'
        );

};



$imageUrl = $item->image_url;
$imageSrcset = $item->image_srcset;



$typeLabel = \App\Support\ItemOptions::label($item->item_type);



$typeIcon = \App\Support\ItemOptions::icon($item->item_type);



$today =
    now()->format('Y-m-d');


@endphp




{{-- ===================================================
 HERO SIMPLE
=================================================== --}}

<section class="container-fluid customer-hero py-5 position-relative overflow-hidden">


<div class="customer-hero-glow position-absolute top-0 start-0 w-100 h-100"></div>



<div class="container position-relative">


<div class="row justify-content-center text-center">


<div class="col-lg-8">


<span class="badge badge-glass rounded-pill px-4 py-2 mb-3">


<i class="fa {{ $typeIcon }} me-2"></i>

{{ $typeLabel }}

</span>



<h1 class="display-5 fw-bold text-white mb-3">

{{ $item->name }}

</h1>



<p class="text-white-soft mb-4">

@if($isService)
Pilih tanggal, jam, lokasi, dan jumlah orang untuk layanan rias Anda.
@else
Pilih varian, tentukan tanggal sewa,
dan masukkan langsung ke keranjang Anda.
@endif

</p>



<a href="{{ route('cart.index') }}"
class="btn btn-cream rounded-pill px-4">

<i class="fa fa-cart-shopping me-2"></i>

Keranjang

</a>


</div>


</div>


</div>


</section>






{{-- ===================================================
 DETAIL PRODUK
=================================================== --}}


<section class="container-fluid py-5 section-cream">


<div class="container">



@if(session('success'))

<div class="alert alert-success rounded-brand">

<i class="fa fa-check me-2"></i>

{{ session('success') }}

</div>

@endif



@if(session('error'))

<div class="alert alert-danger rounded-brand">

<i class="fa fa-warning me-2"></i>

{{ session('error') }}

</div>

@endif




<div class="row g-4">



{{-- FOTO PRODUK --}}

<div class="col-lg-5">


<div class="card border-0 rounded-brand shadow-brand overflow-hidden">


<div class="ratio ratio-3x4 bg-white">


<img src="{{ $imageUrl }}"
@if($imageSrcset) srcset="{{ $imageSrcset }}" @endif
sizes="(max-width: 991px) 92vw, 40vw"
class="w-100 h-100 object-fit-cover"
alt="{{ $item->name }}"
onerror="this.src='{{ asset('img_item_upload/default.jpg') }}'">


</div>


</div>



</div>





{{-- DETAIL + CART --}}

<div class="col-lg-7">



<div class="card border-0 rounded-brand shadow-brand">


<div class="card-body p-4 p-lg-5">



<div class="mb-4">


<span class="badge badge-soft-brand rounded-pill px-3 py-2">

{{ $typeLabel }}

</span>



<h2 class="fw-bold text-brand-dark mt-3 mb-2">

{{ $item->name }}

</h2>



<p class="text-soft">

{{ $item->description
    ?: 'Belum ada deskripsi produk.'
}}

</p>


</div>





{{-- HARGA --}}


<div class="bg-brand-gradient rounded-brand p-4 text-white mb-4">


<small id="item-price-label">

{{ $isService
    ? 'Harga layanan'
    : ($hasVariants ? 'Harga sewa mulai' : 'Harga sewa') }}

</small>


<h2 class="fw-bold mb-0">

<span
id="item-current-price"
data-starting-price="{{ $startingPrice }}"
>
{{ $formatPrice($startingPrice) }}
</span>

<span class="fs-6">

{{ $isService
    ? \App\Support\MakeupServiceOptions::pricingSuffix($servicePricingType)
    : '/3 hari' }}

</span>

</h2>


</div>





{{-- INFO SINGKAT --}}


<div class="row g-3 mb-4">


<div class="col-6">


<div class="bg-cream-soft rounded-brand p-3">


<small class="text-soft d-block">

Kategori

</small>


<strong>

{{ $item->category->cat_name ?? '-' }}

</strong>


</div>


</div>




<div class="col-6">


<div class="bg-cream-soft rounded-brand p-3">


<small class="text-soft d-block">

Gender

</small>


<strong>

{{ $item->gender ?? '-' }}

</strong>


</div>


</div>



@if($item->adat_category)

<div class="col-12">


<div class="bg-cream-soft rounded-brand p-3">


<small class="text-soft d-block">

Adat

</small>


<strong>

{{ $item->adat_category }}

</strong>


</div>


</div>

@endif


@if($isService)
<div class="col-12">
    <div class="bg-cream-soft rounded-brand p-3">
        <small class="text-soft d-block">Jadwal Layanan</small>
        <strong>
            {{ $item->service_duration_minutes ?: 90 }} menit ·
            kapasitas {{ $item->service_slot_capacity ?: 1 }} orang per slot
        </strong>
    </div>
</div>
@endif


</div>





{{-- FORM CART --}}


@if($canOrder)


<form
action="{{ route('cart.add',$item->id) }}"
method="POST"
id="item-cart-form"
>

@csrf


@if($isService)
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label for="service_date" class="fw-bold mb-2">
            Tanggal Rias <span class="text-danger">*</span>
        </label>
        <input
            type="date"
            name="service_date"
            id="service_date"
            min="{{ $today }}"
            value="{{ old('service_date') }}"
            class="form-control rounded-pill @error('service_date') is-invalid @enderror"
            required
        >
        @error('service_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="service_time" class="fw-bold mb-2">
            Jam Mulai <span class="text-danger">*</span>
        </label>
        <input
            type="time"
            name="service_time"
            id="service_time"
            value="{{ old('service_time') }}"
            class="form-control rounded-pill @error('service_time') is-invalid @enderror"
            required
        >
        @error('service_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="service_location_type" class="fw-bold mb-2">
            Lokasi Layanan <span class="text-danger">*</span>
        </label>
        <select
            name="service_location_type"
            id="service_location_type"
            class="form-select rounded-pill @error('service_location_type') is-invalid @enderror"
            required
        >
            @foreach(\App\Support\MakeupServiceOptions::locationTypes() as $value => $label)
                <option value="{{ $value }}" @selected(old('service_location_type', 'salon') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('service_location_type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="item-quantity" class="fw-bold mb-2">
            Jumlah Orang <span class="text-danger">*</span>
        </label>
        <input
            type="number"
            name="service_people_count"
            id="item-quantity"
            min="1"
            max="{{ max(1, (int) ($item->service_slot_capacity ?: 1)) }}"
            value="{{ old('service_people_count', 1) }}"
            class="form-control rounded-pill @error('service_people_count') is-invalid @enderror"
            required
        >
        @error('service_people_count')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 d-none" id="service-address-group">
        <label for="service_location_address" class="fw-bold mb-2">
            Alamat Lokasi Rias <span class="text-danger">*</span>
        </label>
        <textarea
            name="service_location_address"
            id="service_location_address"
            rows="3"
            class="form-control rounded-brand @error('service_location_address') is-invalid @enderror"
            placeholder="Masukkan alamat lengkap lokasi acara"
        >{{ old('service_location_address') }}</textarea>
        @error('service_location_address')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="service_notes" class="fw-bold mb-2">
            Catatan Rias
        </label>
        <textarea
            name="service_notes"
            id="service_notes"
            rows="3"
            class="form-control rounded-brand @error('service_notes') is-invalid @enderror"
            placeholder="Contoh: jenis tampilan, kondisi kulit, atau kebutuhan khusus"
        >{{ old('service_notes') }}</textarea>
        @error('service_notes')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
@else



{{-- VARIAN --}}


@if($hasVariants)


<div class="mb-4">


<label class="fw-bold mb-2">

Pilih Varian

<span class="text-danger">*</span>

</label>



<select
name="item_variant_id"
id="item-variant-select"
class="form-select rounded-pill"
required
>


<option value="">

-- Pilih Ukuran / Warna --

</option>



@foreach($availableVariants as $variant)


<option
value="{{ $variant->id }}"
data-price="{{ $pricingService->itemUnitPrice($item, $variant) }}"
data-stock="{{ $variant->available_stock }}"
{{ (string) old('item_variant_id') === (string) $variant->id ? 'selected' : '' }}
>


{{ $variant->size ?? '-' }}


@if($variant->color)

- {{ $variant->color }}

@endif


| Stok {{ $variant->available_stock }}


| {{ $formatPrice(
$pricingService->itemUnitPrice($item, $variant)
) }}



</option>


@endforeach


</select>


</div>


@endif






{{-- TANGGAL --}}


<div class="row g-3 mb-4">


<div class="col-md-6">


<label class="fw-bold mb-2">

Mulai Sewa

<span class="text-danger">*</span>

</label>



<input
type="date"
name="rental_start"
id="item-rental-start"
class="form-control rounded-pill"
min="{{ $today }}"
value="{{ old('rental_start') }}"
required
>


</div>




<div class="col-md-6">


<label class="fw-bold mb-2">

Selesai Sewa

<span class="text-danger">*</span>

</label>



<input
type="date"
name="rental_end"
id="item-rental-end"
class="form-control rounded-pill"
min="{{ $today }}"
value="{{ old('rental_end') }}"
required
>


</div>



</div>





{{-- QTY --}}


<div class="mb-4">


<label class="fw-bold mb-2">

Jumlah

</label>



<input
type="number"
name="quantity"
id="item-quantity"
class="form-control rounded-pill"
value="{{ old('quantity', 1) }}"
min="1"
>


</div>


@endif





<div
id="item-price-estimate"
class="bg-cream-soft border-cream rounded-brand p-3 mb-4"
data-base-price="{{ $startingPrice }}"
data-has-variants="{{ $hasVariants ? '1' : '0' }}"
data-is-service="{{ $isService ? '1' : '0' }}"
data-pricing-type="{{ $servicePricingType }}"
>

<div class="d-flex justify-content-between gap-3 mb-2">
<span class="text-soft small">
{{ $isService
    ? \App\Support\MakeupServiceOptions::pricingLabel($servicePricingType)
    : 'Harga per 3 hari' }}
</span>
<strong id="estimate-unit-price" class="text-brand-dark">
{{ $formatPrice($startingPrice) }}
</strong>
</div>

<div class="d-flex justify-content-between gap-3 mb-2">
<span class="text-soft small">{{ $isService ? 'Jumlah orang' : 'Durasi × jumlah' }}</span>
<strong id="estimate-multiplier" class="text-brand-dark">
{{ $isService ? '1 orang' : '1 hari (1 periode) × 1' }}
</strong>
</div>

<div class="d-flex justify-content-between gap-3 pt-2 border-top">
<span class="text-brand-dark fw-bold">Estimasi total</span>
<strong id="estimate-total" class="text-brand">
{{ $formatPrice($startingPrice) }}
</strong>
</div>

<small id="estimate-help" class="text-soft d-block mt-2">
@if($isService)
Total jasa tidak dikalikan jumlah hari sewa.
@elseif($hasVariants)
Pilih varian dan tanggal sewa untuk melihat total yang akan masuk ke keranjang.
@else
Tarif berlaku untuk setiap periode maksimal 3 hari sewa.
@endif
</small>

</div>


<button
type="submit"
class="btn btn-brand rounded-pill w-100 py-3"
>


<i class="fa {{ $isService ? 'fa-calendar-check' : 'fa-cart-plus' }} me-2"></i>


{{ $isService ? 'Pesan Jadwal Rias' : 'Masukkan ke Keranjang' }}


</button>



</form>


@else


<div class="alert alert-warning rounded-brand">

<i class="fa fa-info-circle me-2"></i>

Produk belum dapat dipesan.
Silakan hubungi admin.

</div>


@endif



</div>


</div>



</div>



</div>


{{-- ===================================================
 RINGKASAN VARIAN
=================================================== --}}


@if($hasVariants)

<div class="card border-0 rounded-brand shadow-brand mt-4">


<div class="card-body p-4">


<div class="d-flex justify-content-between align-items-center mb-3">


<h5 class="fw-bold text-brand-dark mb-0">

Pilihan Tersedia

</h5>



<span class="badge badge-soft-brand rounded-pill">

{{ $availableVariants->count() }} Varian

</span>


</div>



<div class="row g-3">


@foreach($availableVariants->take(6) as $variant)


<div class="col-md-6">


<div class="bg-cream-soft border-cream rounded-brand p-3">


<div class="d-flex justify-content-between gap-3">


<div>


<strong class="text-brand-dark d-block">

{{ $variant->size ?? 'Standard' }}

</strong>


@if($variant->color)

<small class="text-soft">

Warna {{ $variant->color }}

</small>

@endif


</div>



<div class="text-end">


<strong class="text-brand">

{{ $formatPrice(
$variant->daily_price ?? $item->price
) }}

<small>/3 hari</small>

</strong>


<small class="text-soft d-block">

Stok {{ $variant->available_stock }}

</small>


</div>


</div>


</div>


</div>


@endforeach


</div>



</div>


</div>


@endif








{{-- ===================================================
 INFORMASI SEWA
=================================================== --}}



<div class="card border-0 rounded-brand shadow-brand mt-4">


<div class="card-body p-4">



<h5 class="fw-bold text-brand-dark mb-4">

Informasi {{ $isService ? 'Pemesanan Jasa Rias' : 'Penyewaan' }}

</h5>



<div class="row g-3">


<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa fa-calendar text-brand mb-2"></i>


<strong class="d-block">

{{ $isService ? 'Pilih Jadwal' : 'Pilih Tanggal' }}

</strong>


<small class="text-soft">

{{ $isService
    ? 'Tentukan tanggal, jam mulai, dan lokasi layanan.'
    : 'Sesuaikan dengan jadwal acara Anda.' }}

</small>


</div>


</div>




<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa {{ $isService ? 'fa-users' : 'fa-box' }} text-brand mb-2"></i>


<strong class="d-block">

{{ $isService ? 'Cek Kapasitas' : 'Cek Stok' }}

</strong>


<small class="text-soft">

{{ $isService ? 'Jumlah orang harus sesuai kapasitas slot.' : 'Pastikan item tersedia.' }}

</small>


</div>


</div>




<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa fa-cart-shopping text-brand mb-2"></i>


<strong class="d-block">

{{ $isService ? 'Simpan Jadwal' : 'Masuk Keranjang' }}

</strong>


<small class="text-soft">

{{ $isService ? 'Lanjutkan checkout tanpa rentang tanggal sewa.' : 'Gabungkan dengan item lain.' }}

</small>


</div>


</div>



</div>


</div>


</div>








{{-- ===================================================
 CTA BAWAH
=================================================== --}}


<div class="text-center mt-5">


<a href="{{ route('catalog') }}"
class="btn btn-brand-outline rounded-pill px-5 py-3">


<i class="fa fa-arrow-left me-2"></i>


Kembali ke Katalog


</a>


</div>



</div>


</section>



@endsection






@section('script')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('item-cart-form');
    const variantSelect = document.getElementById('item-variant-select');
    const startDate = document.getElementById('item-rental-start');
    const endDate = document.getElementById('item-rental-end');
    const quantityInput = document.getElementById('item-quantity');
    const estimateBox = document.getElementById('item-price-estimate');
    const currentPrice = document.getElementById('item-current-price');
    const priceLabel = document.getElementById('item-price-label');
    const estimateUnit = document.getElementById('estimate-unit-price');
    const estimateMultiplier = document.getElementById('estimate-multiplier');
    const estimateTotal = document.getElementById('estimate-total');
    const estimateHelp = document.getElementById('estimate-help');
    const locationType = document.getElementById('service_location_type');
    const addressGroup = document.getElementById('service-address-group');
    const addressInput = document.getElementById('service_location_address');

    if (!form || !estimateBox) {
        return;
    }

    const basePrice = Number(estimateBox.dataset.basePrice || 0);
    const hasVariants = estimateBox.dataset.hasVariants === '1';
    const isService = estimateBox.dataset.isService === '1';
    const pricingType = estimateBox.dataset.pricingType || 'per_person';

    function formatRupiah(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(Number(value || 0));
    }

    function selectedUnitPrice() {
        if (!variantSelect || !variantSelect.value) {
            return basePrice;
        }

        return Number(
            variantSelect.options[variantSelect.selectedIndex]?.dataset.price
            || basePrice
        );
    }

    function rentalDays() {
        if (!startDate?.value || !endDate?.value) {
            return 1;
        }

        const start = new Date(startDate.value + 'T00:00:00');
        const end = new Date(endDate.value + 'T00:00:00');
        const difference = Math.floor((end - start) / 86400000);

        return Math.max(1, difference + 1);
    }

    function rentalPeriods(days) {
        return Math.max(1, Math.ceil(days / 3));
    }

    function updateEstimate() {
        const unitPrice = selectedUnitPrice();
        const days = rentalDays();
        const periods = rentalPeriods(days);
        const quantity = Math.max(1, Number(quantityInput?.value || 1));
        const billableQuantity = isService && pricingType === 'per_session'
            ? 1
            : quantity;
        const total = unitPrice
            * (isService ? 1 : periods)
            * billableQuantity;
        const variantChosen = !hasVariants || Boolean(variantSelect?.value);

        if (currentPrice) {
            currentPrice.textContent = formatRupiah(unitPrice);
        }

        if (priceLabel) {
            priceLabel.textContent = isService
                ? 'Harga layanan'
                : (variantChosen ? 'Harga sewa varian' : 'Harga sewa mulai');
        }

        if (estimateUnit) {
            estimateUnit.textContent = formatRupiah(unitPrice);
        }

        if (estimateMultiplier) {
            estimateMultiplier.textContent = isService
                ? quantity + ' orang'
                : days + ' hari (' + periods + ' periode) × ' + quantity;
        }

        if (estimateTotal) {
            estimateTotal.textContent = variantChosen
                ? formatRupiah(total)
                : 'Pilih varian';
        }

        if (estimateHelp) {
            if (isService) {
                estimateHelp.textContent = pricingType === 'per_session'
                    ? formatRupiah(unitPrice)
                        + ' per sesi untuk ' + quantity
                        + ' orang. Tidak dikalikan jumlah hari.'
                    : formatRupiah(unitPrice) + ' × ' + quantity
                        + ' orang. Tidak dikalikan jumlah hari.';
            } else {
                estimateHelp.textContent = variantChosen
                    ? formatRupiah(unitPrice) + ' per 3 hari × ' + periods
                        + ' periode × ' + quantity
                        + ' item. Keranjang menggunakan perhitungan yang sama.'
                    : 'Pilih varian untuk memastikan tarif sewa per 3 hari yang digunakan.';
            }
        }
    }

    function syncServiceLocation() {
        if (!locationType || !addressGroup || !addressInput) {
            return;
        }

        const needsAddress = locationType.value === 'customer_location';
        addressGroup.classList.toggle('d-none', !needsAddress);
        addressInput.required = needsAddress;

        if (!needsAddress) {
            addressInput.value = '';
        }
    }

    if (startDate && endDate) {
        startDate.addEventListener('change', function () {
            endDate.min = startDate.value;

            if (endDate.value && endDate.value < startDate.value) {
                endDate.value = '';
            }

            updateEstimate();
        });

        endDate.addEventListener('change', updateEstimate);
    }

    variantSelect?.addEventListener('change', updateEstimate);
    quantityInput?.addEventListener('input', updateEstimate);
    locationType?.addEventListener('change', syncServiceLocation);
    syncServiceLocation();
    updateEstimate();

    form.addEventListener('submit', function () {
        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = true;
            button.innerHTML =
                '<i class="fa fa-spinner fa-spin me-2"></i>Menambahkan...';
        }
    });
});
</script>

@endsection
