@extends('admin.layouts.master')
@section('title', 'Tambah Item')

@section('content')

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Tambah Item</h3>
            <p class="text-muted mb-0">
                Tambahkan item persewaan pakaian, aksesoris, dan jasa rias.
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
placeholder="Contoh: Baju Adat Jawa Modern"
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


</div>





{{-- JENIS ITEM --}}
<div class="col-md-4 mb-3">

<label class="form-label">
Jenis Item <span class="text-danger">*</span>
</label>


<select name="item_type"
id="item_type"
class="form-select"
required>


<option value="">
-- Pilih Jenis --
</option>


<option value="baju_adat"
{{ old('item_type')=='baju_adat'?'selected':'' }}>
Pakaian
</option>


<option value="aksesoris"
{{ old('item_type')=='aksesoris'?'selected':'' }}>
Aksesoris
</option>


<option value="jasa_rias"
{{ old('item_type')=='jasa_rias'?'selected':'' }}>
Jasa Rias
</option>


</select>


</div>





{{-- TEMA --}}
<div class="col-md-4 mb-3">

<label class="form-label">
Kategori Tema
</label>


<input type="text"
name="adat_category"
class="form-control"
value="{{ old('adat_category') }}"
placeholder="Adat Jawa / Karnaval / Wedding / Wisuda">


<small class="text-muted">
Isi sesuai tema penggunaan item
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


<option value="Laki-laki"
{{old('gender')=='Laki-laki'?'selected':''}}>
Laki-laki
</option>


<option value="Perempuan"
{{old('gender')=='Perempuan'?'selected':''}}>
Perempuan
</option>


<option value="Unisex"
{{old('gender')=='Unisex'?'selected':''}}>
Unisex
</option>


</select>


</div>






{{-- HARGA --}}
<div class="col-md-6 mb-3">

<label class="form-label">
Harga Sewa <span class="text-danger">*</span>
</label>


<div class="input-group">

<span class="input-group-text">
Rp
</span>


<input type="number" name="price" id="price"
                                   class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price') }}" min="0" required>
                            @error('price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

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
Nonaktif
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
placeholder="Contoh: Baju adat Jawa lengkap dengan kain dan aksesoris">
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
class="form-control"
accept=".jpg,.jpeg,.png,.webp">



<small class="text-muted">
Format: JPG, PNG, WEBP maksimal 2MB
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


</script>


@endsection
