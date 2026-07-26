@extends('customer.layouts.master')

@section('title', $item->name . ' - Quin Salon')

@section('content')

@php

$typeLabels = [
    'baju_adat' => 'Baju Adat',
    'aksesoris' => 'Aksesoris',
    'jasa_rias' => 'Jasa Rias',
];

$typeIcons = [
    'baju_adat' => 'fa-shirt',
    'aksesoris' => 'fa-crown',
    'jasa_rias' => 'fa-wand-magic-sparkles',
];


$variants = $item->itemVariants
    ->where('is_active', true);


$availableVariants = $variants
    ->where('available_stock', '>', 0);


$hasVariants = $availableVariants->count() > 0;


$canOrder =
    $hasVariants
    || $item->item_type === 'jasa_rias';


$formatPrice = function ($value) {

    return 'Rp'
        . number_format(
            (float) ($value ?? 0),
            0,
            ',',
            '.'
        );

};



$imageUrl =
    $item->img
        ? asset('img_item_upload/'.$item->img)
        : asset('img_item_upload/default.jpg');



$typeLabel =
    $typeLabels[$item->item_type]
    ?? 'Item';



$typeIcon =
    $typeIcons[$item->item_type]
    ?? 'fa-box';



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

Pilih varian, tentukan tanggal sewa,
dan masukkan langsung ke keranjang Anda.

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


<small>

Harga mulai

</small>


<h2 class="fw-bold mb-0">

{{ $formatPrice($item->price) }}

<span class="fs-6">

/hari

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


</div>





{{-- FORM CART --}}


@if($canOrder)


<form
action="{{ route('cart.add',$item->id) }}"
method="POST"
>

@csrf



{{-- VARIAN --}}


@if($hasVariants)


<div class="mb-4">


<label class="fw-bold mb-2">

Pilih Varian

<span class="text-danger">*</span>

</label>



<select
name="item_variant_id"
class="form-select rounded-pill"
required
>


<option value="">

-- Pilih Ukuran / Warna --

</option>



@foreach($availableVariants as $variant)


<option value="{{ $variant->id }}">


{{ $variant->size ?? '-' }}


@if($variant->color)

- {{ $variant->color }}

@endif


| Stok {{ $variant->available_stock }}


| {{ $formatPrice(
$variant->daily_price ?? $item->price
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
class="form-control rounded-pill"
min="{{ $today }}"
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
class="form-control rounded-pill"
min="{{ $today }}"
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
class="form-control rounded-pill"
value="1"
min="1"
>


</div>





<button
type="submit"
class="btn btn-brand rounded-pill w-100 py-3"
>


<i class="fa fa-cart-plus me-2"></i>


Masukkan ke Keranjang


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

Informasi Penyewaan

</h5>



<div class="row g-3">


<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa fa-calendar text-brand mb-2"></i>


<strong class="d-block">

Pilih Tanggal

</strong>


<small class="text-soft">

Sesuaikan dengan jadwal acara Anda.

</small>


</div>


</div>




<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa fa-box text-brand mb-2"></i>


<strong class="d-block">

Cek Stok

</strong>


<small class="text-soft">

Pastikan item tersedia.

</small>


</div>


</div>




<div class="col-md-4">


<div class="bg-cream-soft rounded-brand p-3 h-100">


<i class="fa fa-cart-shopping text-brand mb-2"></i>


<strong class="d-block">

Masuk Keranjang

</strong>


<small class="text-soft">

Gabungkan dengan item lain.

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


document.addEventListener(
'DOMContentLoaded',
function(){


const startDate =
document.querySelector(
'input[name="rental_start"]'
);



const endDate =
document.querySelector(
'input[name="rental_end"]'
);




if(startDate && endDate){


startDate.addEventListener(
'change',
function(){


endDate.min =
startDate.value;


if(
endDate.value &&
endDate.value < startDate.value
){

endDate.value = '';

}


});


}





const form =
document.querySelector(
'form[action*="cart"]'
);



if(form){


form.addEventListener(
'submit',
function(){


const button =
form.querySelector(
'button[type="submit"]'
);



if(button){


button.disabled = true;



button.innerHTML =
`
<i class="fa fa-spinner fa-spin me-2"></i>
Menambahkan...
`;



}



});


}



});


</script>

@endsection
