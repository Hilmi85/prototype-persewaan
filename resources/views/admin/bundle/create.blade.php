@extends('admin.layouts.master')
@section('title', 'Tambah Bundle')

@section('content')

@php

$items = collect($items ?? []);

$selectedItems = collect(old('bundle_items', []))
    ->map(fn($value)=>(int)$value)
    ->values();


$jenisAcaraOptions = [
    'Pernikahan',
    'Lamaran',
    'Wisuda',
    'Photoshoot',
    'Karnaval',
    'Fashion Show',
    'Pentas Seni',
    'Acara Adat',
    'Acara Sekolah',
    'Lainnya'
];


$kategoriAdatOptions = [
    'Jawa',
    'Sunda',
    'Bali',
    'Minang',
    'Batak',
    'Bugis',
    'Modern',
    'Wedding',
    'Karnaval',
    'Wisuda',
    'Lainnya'
];


$genderOptions = [
    'Laki-laki',
    'Perempuan',
    'Couple',
    'Anak',
    'Unisex'
];


$budgetOptions = [
    'Rendah',
    'Sedang',
    'Tinggi',
    'Premium'
];


$selectedButuhRias = old('butuh_rias','1');
$selectedCustom = old('is_custom','0');
$selectedStatus = old('is_active','1');

@endphp



<div class="page-heading">

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

<div>
<h3>Tambah Bundle</h3>

<p class="text-muted mb-0">
Buat paket persewaan berisi kombinasi pakaian, aksesoris, dan layanan rias.
</p>

</div>


<a href="{{route('bundles.index')}}"
class="btn btn-secondary">

<i class="bi bi-arrow-left me-1"></i>
Kembali

</a>


</div>

</div>



<div class="page-content">

<section class="section">


@if($errors->any())

<div class="alert alert-danger">

<strong>
Data belum valid.
</strong>

<ul class="mb-0 mt-2">

@foreach($errors->all() as $error)

<li>
{{$error}}
</li>

@endforeach

</ul>

</div>

@endif



<div class="card">


<div class="card-header">

<h4 class="card-title">

<i class="bi bi-box-seam me-1"></i>

Form Tambah Bundle

</h4>

</div>



<div class="card-body">


<form action="{{route('bundles.store')}}"
method="POST">

@csrf



<div class="row">



{{-- NAMA BUNDLE --}}

<div class="col-md-6 mb-3">

<label class="form-label">
Nama Bundle <span class="text-danger">*</span>
</label>


<input type="text"
name="bundle_name"
id="bundle_name"
class="form-control"
value="{{old('bundle_name')}}"
placeholder="Contoh: Paket Wedding Premium"
required>


</div>





{{-- KODE --}}

<div class="col-md-6 mb-3">

<label class="form-label">
Kode Bundle <span class="text-danger">*</span>
</label>


<input type="text"
name="bundle_code"
id="bundle_code"
class="form-control"
value="{{old('bundle_code')}}"
placeholder="Contoh: BDL-WEDDING-001"
required>


<small class="text-muted">
Kode dapat dibuat otomatis dari nama bundle.
</small>


</div>





{{-- JENIS ACARA --}}

<div class="col-md-6 mb-3">

<label class="form-label">
Jenis Acara
</label>


<select name="jenis_acara"
class="form-select">


<option value="">
Pilih Jenis Acara
</option>


@foreach($jenisAcaraOptions as $jenis)

<option value="{{$jenis}}"
{{old('jenis_acara')==$jenis?'selected':''}}>

{{$jenis}}

</option>

@endforeach


</select>


</div>





{{-- KATEGORI ADAT --}}

<div class="col-md-6 mb-3">

<label class="form-label">
Tema / Konsep Bundle
</label>


<select name="kategori_adat"
class="form-select">


<option value="">
Pilih Tema Bundle
</option>


@foreach($kategoriAdatOptions as $kategori)

<option value="{{$kategori}}"
{{old('kategori_adat')==$kategori?'selected':''}}>

{{$kategori}}

</option>

@endforeach


</select>


<small class="text-muted">
Digunakan sebagai konsep pakaian atau suasana acara.
</small>


</div>





{{-- GENDER --}}

<div class="col-md-4 mb-3">

<label class="form-label">
Target Pengguna
</label>


<select name="gender"
class="form-select">


<option value="">
Pilih Target
</option>


@foreach($genderOptions as $gender)

<option value="{{$gender}}"
{{old('gender')==$gender?'selected':''}}>

{{$gender}}

</option>


@endforeach


</select>


</div>





{{-- RIAS --}}

<div class="col-md-4 mb-3">

<label class="form-label">
Butuh Rias <span class="text-danger">*</span>
</label>


<select name="butuh_rias"
class="form-select"
required>


<option value="1"
{{$selectedButuhRias=='1'?'selected':''}}>
Ya
</option>


<option value="0"
{{$selectedButuhRias=='0'?'selected':''}}>
Tidak
</option>


</select>


</div>





{{-- BUDGET --}}

<div class="col-md-4 mb-3">

<label class="form-label">
Kategori Budget
</label>


<select name="budget_category"
class="form-select">


<option value="">
Pilih Budget
</option>


@foreach($budgetOptions as $budget)

<option value="{{$budget}}"
{{old('budget_category')==$budget?'selected':''}}>

{{$budget}}

</option>

@endforeach


</select>


</div>





{{-- HARGA --}}

<div class="col-md-4 mb-3">


<label class="form-label">
Harga Bundle <span class="text-danger">*</span>
</label>


<div class="input-group">

<span class="input-group-text">
Rp
</span>


<input type="number"
name="price"
class="form-control"
min="0"
value="{{old('price',0)}}"
required>


</div>


</div>





{{-- CUSTOM --}}

<div class="col-md-4 mb-3">


<label class="form-label">
Paket Custom <span class="text-danger">*</span>
</label>


<select name="is_custom"
class="form-select"
required>


<option value="0"
{{$selectedCustom=='0'?'selected':''}}>
Tidak
</option>


<option value="1"
{{$selectedCustom=='1'?'selected':''}}>
Ya
</option>


</select>


<small class="text-muted">
Sebagai alternatif jika rekomendasi tidak ditemukan.
</small>


</div>





{{-- STATUS --}}

<div class="col-md-4 mb-3">


<label class="form-label">
Status
</label>


<select name="is_active"
class="form-select">


<option value="1"
{{$selectedStatus=='1'?'selected':''}}>
Aktif
</option>


<option value="0"
{{$selectedStatus=='0'?'selected':''}}>
Nonaktif
</option>


</select>


</div>






{{-- DESKRIPSI --}}

<div class="col-12 mb-3">


<label class="form-label">
Deskripsi Bundle
</label>


<textarea name="description"
rows="4"
class="form-control"
placeholder="Contoh: Paket lengkap wedding terdiri dari gaun, aksesoris, dan jasa rias">

{{old('description')}}

</textarea>


</div>



</div>




<div class="alert alert-info">

<i class="bi bi-info-circle me-1"></i>

Pilih item yang akan menjadi isi bundle.
Pemilihan varian ukuran dilakukan pada tahap transaksi.

</div>





<div class="table-responsive mb-4">


<table class="table table-bordered align-middle">


<thead>

<tr>

<th style="width:70px">
Pilih
</th>

<th>
Item
</th>

<th>
Kategori
</th>

<th>
Jenis
</th>

<th>
Tema
</th>

<th>
Gender
</th>

<th>
Qty
</th>

<th>
Status
</th>


</tr>


</thead>




<tbody>


@forelse($items as $item)


@php

$isChecked=$selectedItems->contains((int)$item->id);

$variantCount=$item->itemVariants
->where('is_active',true)
->where('available_stock','>',0)
->count();

@endphp



<tr>


<td class="text-center">


<input type="checkbox"
name="bundle_items[]"
value="{{$item->id}}"
class="form-check-input"
{{$isChecked?'checked':''}}>


</td>



<td>

<div class="fw-semibold">
{{$item->name}}
</div>


<small>
Rp{{number_format($item->price ?? 0,0,',','.')}}
</small>


</td>



<td>
{{$item->category->cat_name ?? '-'}}
</td>



<td>
{{str_replace('_',' ',$item->item_type ?? '-')}}
</td>



<td>
{{$item->adat_category ?? '-'}}
</td>



<td>
{{$item->gender ?? '-'}}
</td>



<td>

<input type="number"
name="item_quantities[{{$item->id}}]"
class="form-control form-control-sm"
min="1"
value="{{old("item_quantities.$item->id",1)}}">

</td>



<td>


@if($variantCount)

<span class="badge bg-success">

{{$variantCount}} varian

</span>


@else

<span class="badge bg-warning text-dark">

Perlu cek

</span>


@endif


</td>


</tr>



@empty


<tr>

<td colspan="8"
class="text-center">

Belum ada item aktif.

</td>


</tr>


@endforelse


</tbody>


</table>


</div>





<button class="btn btn-primary">

<i class="bi bi-save me-1"></i>
Simpan Bundle

</button>



<a href="{{route('bundles.index')}}"
class="btn btn-light-secondary">

Batal

</a>



</form>


</div>


</div>



</section>

</div>





<script>

document.addEventListener('DOMContentLoaded',function(){


const name=document.getElementById('bundle_name');

const code=document.getElementById('bundle_code');


name.addEventListener('blur',function(){


if(!code.value.trim()){


let value=name.value
.toUpperCase()
.replace(/[^A-Z0-9]+/g,'-');


code.value='BDL-'+value.substring(0,30);


}


});


});


</script>


@endsection
