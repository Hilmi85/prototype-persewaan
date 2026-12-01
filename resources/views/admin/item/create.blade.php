@extends('admin.layouts.master')
@section('title', 'Tambah Item')

@section('content')

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Tambah Item</h3>
            <p class="text-muted mb-0">
                Tambahkan pakaian adat, pakaian karnaval, aksesoris,
                atau jasa rias dalam kategori yang sesuai.
            </p>
        </div>

        <div>
            <a href="{{ route('items.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>
        </div>
    </div>
</div>


<div class="page-content">
<section class="section">

<div class="card">

<div class="card-header">
    <h4 class="card-title">
        <i class="bi bi-box-seam me-1"></i>
        Form Tambah Item
    </h4>
</div>


<div class="card-body">

@if(session('error'))
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
</div>
@endif

@if($errors->any())
<div class="alert alert-danger">
    <strong>Data item belum dapat disimpan.</strong>
    <ul class="mb-0 mt-2">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form action="{{ route('items.store') }}"
      method="POST"
      enctype="multipart/form-data">

@csrf


<div class="row">


{{-- NAMA ITEM --}}
<div class="col-md-6 mb-3">

<label class="form-label">
Nama Item <span class="text-danger">*</span>
</label>

<input type="text"
name="name"
class="form-control @error('name') is-invalid @enderror"
value="{{ old('name') }}"
placeholder="Contoh: Kostum Karnaval Garuda"
required>

@error('name')
<div class="invalid-feedback">
{{ $message }}
</div>
@enderror

</div>



{{-- KATEGORI --}}
<div class="col-md-6 mb-3">

<label class="form-label">
Kategori Produk <span class="text-danger">*</span>
</label>


<select name="category_id"
class="form-select @error('category_id') is-invalid @enderror"
required>


<option value="">
-- Pilih Kategori --
</option>


@foreach($categories as $category)

<option value="{{ $category->id }}"
{{ old('category_id') == $category->id ? 'selected':'' }}>

{{ $category->cat_name }}

</option>

@endforeach


</select>


@error('category_id')
<div class="invalid-feedback">
{{ $message }}
</div>
@enderror

<small class="text-muted">
Belum ada kategori yang dibutuhkan?
<a href="{{ route('categories.create') }}">Tambah kategori baru</a>.
</small>

</div>





{{-- JENIS ITEM --}}
<div class="col-md-4 mb-3">

<label class="form-label">
Jenis Item <span class="text-danger">*</span>
</label>


<select name="item_type"
id="item_type"
class="form-select @error('item_type') is-invalid @enderror"
required>


<option value="">
-- Pilih Jenis --
</option>


@foreach($itemTypeOptions as $value => $label)
<option value="{{ $value }}"
{{ \App\Support\ItemOptions::canonicalType(old('item_type'), true) === $value ? 'selected' : '' }}>
{{ $label }}
</option>
@endforeach


</select>

@error('item_type')
<div class="invalid-feedback">
{{ $message }}
</div>
@enderror

<small class="text-muted">
Jenis menentukan perilaku stok. Gunakan Kategori Produk untuk
membedakan Pakaian Adat, Pakaian Karnaval, dan koleksi lainnya.
</small>

</div>





{{-- TEMA --}}
<div class="col-md-4 mb-3">

<label class="form-label" for="adat_category">
Tema / Adat
</label>


<input
type="text"
name="adat_category"
id="adat_category"
list="itemThemeOptions"
maxlength="255"
value="{{ old('adat_category') }}"
class="form-control @error('adat_category') is-invalid @enderror"
placeholder="Contoh: Jawa atau Karnaval Nusantara"
>

<datalist id="itemThemeOptions">
@foreach($themeOptions as $option)
<option value="{{ $option }}"></option>
@endforeach
</datalist>

@error('adat_category')
<div class="invalid-feedback">
{{ $message }}
</div>
@enderror


<small class="text-muted">
Opsional dan dapat diisi bebas sesuai tema penggunaan item.
</small>


</div>





{{-- GENDER --}}
<div class="col-md-4 mb-3">

<label class="form-label">
Gender
</label>


<select name="gender"
class="form-select">


<option value="">
-- Pilih Gender --
</option>


@foreach($genderOptions as $option)
<option value="{{ $option }}" {{ old('gender') === $option ? 'selected' : '' }}>{{ $option }}</option>
@endforeach


</select>


</div>






{{-- HARGA --}}
<div class="col-md-6 mb-3">

<label class="form-label">
<span id="item-price-label">Harga sewa per 3 hari</span>
<span class="text-danger">*</span>
</label>


<div class="input-group">

<span class="input-group-text">
Rp
</span>


<input type="number" name="price" id="price"
                                   class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price') }}" min="0" required>
                            <span class="input-group-text" id="item-price-suffix">/3 hari</span>
                            @error('price')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror

</div>


</div>



{{-- STATUS --}}
<div
    id="service-config"
    class="col-12 mb-3 {{ \App\Support\ItemOptions::isService(old('item_type')) ? '' : 'd-none' }}"
>
    <div class="alert alert-light border mb-0">
        <h5 class="mb-3">
            <i class="bi bi-calendar2-check me-1"></i>
            Pengaturan Jadwal Jasa Rias
        </h5>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="service_pricing_type" class="form-label">
                    Dasar Harga <span class="text-danger">*</span>
                </label>
                <select
                    name="service_pricing_type"
                    id="service_pricing_type"
                    class="form-select @error('service_pricing_type') is-invalid @enderror"
                >
                    @foreach($servicePricingOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('service_pricing_type', 'per_person') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('service_pricing_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="text-muted">Harga item dihitung per orang atau satu sesi.</small>
            </div>

            <div class="col-md-4 mb-3">
                <label for="service_duration_minutes" class="form-label">
                    Durasi Layanan <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input
                        type="number"
                        name="service_duration_minutes"
                        id="service_duration_minutes"
                        min="15"
                        max="720"
                        step="15"
                        value="{{ old('service_duration_minutes', 90) }}"
                        class="form-control @error('service_duration_minutes') is-invalid @enderror"
                    >
                    <span class="input-group-text">menit</span>
                </div>
                @error('service_duration_minutes')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label for="service_slot_capacity" class="form-label">
                    Kapasitas per Slot <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input
                        type="number"
                        name="service_slot_capacity"
                        id="service_slot_capacity"
                        min="1"
                        max="100"
                        value="{{ old('service_slot_capacity', 1) }}"
                        class="form-control @error('service_slot_capacity') is-invalid @enderror"
                    >
                    <span class="input-group-text">orang</span>
                </div>
                @error('service_slot_capacity')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <small class="text-muted">Mencegah jadwal melebihi kapasitas tim rias.</small>
            </div>
        </div>
    </div>
</div>


{{-- STATUS --}}
<div class="col-md-6 mb-3">

<label class="form-label">
Status Item
</label>


<select name="is_active"
class="form-select">


<option value="1">
Aktif
</option>


<option value="0">
Tidak Aktif
</option>


</select>


</div>







{{-- DESKRIPSI --}}
<div class="col-12 mb-3">

<label class="form-label">
Deskripsi Item
</label>


<textarea name="description"
rows="4"
class="form-control"
placeholder="Contoh: Pakaian karnaval lengkap dengan aksesori pendukung">
{{old('description')}}
</textarea>


</div>






{{-- GAMBAR --}}
<div class="col-md-8 mb-4">


<label class="form-label">
Foto Item
</label>


<input type="file"
name="img"
id="img"
class="form-control @error('img') is-invalid @enderror"
accept=".jpg,.jpeg,.png,.webp">

@error('img')
<div class="invalid-feedback">{{ $message }}</div>
@enderror



<small class="text-muted">
Format: JPG, PNG, WEBP maksimal 5MB
</small>


</div>



{{-- PREVIEW --}}
<div class="col-md-4 mb-4">

<img id="preview"
src=""
class="img-thumbnail d-none"
style="height:150px">


</div>



</div>



<div class="d-flex gap-2">


<button class="btn btn-primary">

<i class="bi bi-save me-1"></i>
Simpan Item

</button>


<a href="{{route('items.index')}}"
class="btn btn-light-secondary">

Batal

</a>


</div>


</form>


</div>

</div>


</section>
</div>



<script>

document.getElementById('img')
.addEventListener('change',function(e){


let file=e.target.files[0];

let preview=document.getElementById('preview');


if(file){

preview.src=URL.createObjectURL(file);

preview.classList.remove('d-none');

}


});

const itemTypeInput = document.getElementById('item_type');
const serviceConfig = document.getElementById('service-config');
const pricingTypeInput = document.getElementById('service_pricing_type');
const itemPriceLabel = document.getElementById('item-price-label');
const itemPriceSuffix = document.getElementById('item-price-suffix');

function toggleServiceConfig() {
    const isService = itemTypeInput.value === 'jasa_rias';
    serviceConfig.classList.toggle('d-none', !isService);

    serviceConfig.querySelectorAll('input, select').forEach(function (field) {
        field.required = isService;
    });

    itemPriceLabel.textContent = isService
        ? 'Harga layanan'
        : 'Harga sewa per 3 hari';
    itemPriceSuffix.textContent = isService
        ? (pricingTypeInput.value === 'per_session' ? '/sesi' : '/orang')
        : '/3 hari';
}

itemTypeInput.addEventListener('change', toggleServiceConfig);
pricingTypeInput.addEventListener('change', toggleServiceConfig);
toggleServiceConfig();


</script>


@endsection
