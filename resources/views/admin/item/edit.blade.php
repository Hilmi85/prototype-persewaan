@extends('admin.layouts.master')
@section('title', 'Edit Item')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Edit Item</h3>
            <p class="text-muted mb-0">
                Perbarui pakaian, aksesoris, atau jasa tanpa membatasi
                kategori koleksi yang dikelola.
            </p>
        </div>
        <div>
            <a href="{{ route('items.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Form Edit Item</h4>
            </div>

            <div class="card-body">
                @if(session('error'))
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <strong>Data item belum dapat diperbarui.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('items.update', $item->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Item</label>
                            <input type="text" name="name" id="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $item->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select name="category_id" id="category_id"
                                    class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ old('category_id', $item->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->cat_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                Gunakan kategori untuk membedakan Pakaian Adat,
                                Pakaian Karnaval, usia, gender, atau koleksi lain.
                                <a href="{{ route('categories.create') }}">Tambah kategori</a>.
                            </small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="item_type" class="form-label">Jenis Item</label>
                            <select name="item_type" id="item_type"
                                    class="form-select @error('item_type') is-invalid @enderror" required>
                                @foreach($itemTypeOptions as $value => $label)
                                    <option value="{{ $value }}"
                                        {{ \App\Support\ItemOptions::canonicalType(old('item_type', $item->item_type), true) === $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('item_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                Kategori Produk membedakan Pakaian Adat,
                                Pakaian Karnaval, dan koleksi lainnya.
                            </small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="adat_category" class="form-label">Tema / Adat</label>
                            <input
                                type="text"
                                name="adat_category"
                                id="adat_category"
                                list="itemThemeOptions"
                                maxlength="255"
                                class="form-control @error('adat_category') is-invalid @enderror"
                                value="{{ old('adat_category', $item->adat_category) }}"
                                placeholder="Contoh: Jawa atau Karnaval Nusantara"
                            >
                            <datalist id="itemThemeOptions">
                                @foreach($themeOptions as $option)
                                    <option value="{{ $option }}"></option>
                                @endforeach
                            </datalist>
                            @error('adat_category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                Opsional dan dapat diisi bebas sesuai tema item.
                            </small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select name="gender" id="gender"
                                    class="form-select @error('gender') is-invalid @enderror">
                                <option value="">-- Pilih Gender --</option>
                                @foreach($genderOptions as $option)
                                    <option value="{{ $option }}" {{ old('gender', $item->gender) === $option ? 'selected' : '' }}>{{ $option }}</option>
                                @endforeach
                            </select>
                            @error('gender')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">
                                <span id="item-price-label">
                                    {{ \App\Support\ItemOptions::isService(old('item_type', $item->item_type))
                                        ? 'Harga layanan'
                                        : 'Harga sewa per 3 hari' }}
                                </span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="price" id="price"
                                       class="form-control @error('price') is-invalid @enderror"
                                       value="{{ old('price', $item->price) }}" min="0" required>
                                <span class="input-group-text" id="item-price-suffix">
                                    {{ \App\Support\ItemOptions::isService(old('item_type', $item->item_type))
                                        ? (old('service_pricing_type', $item->service_pricing_type) === 'per_session' ? '/sesi' : '/orang')
                                        : '/3 hari' }}
                                </span>
                            </div>
                            @error('price')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="is_active" class="form-label">Status</label>
                            <select name="is_active" id="is_active"
                                    class="form-select @error('is_active') is-invalid @enderror" required>
                                <option value="1" {{ old('is_active', $item->is_active) == 1 ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ old('is_active', $item->is_active) == 0 ? 'selected' : '' }}>Tidak Aktif</option>
                            </select>
                            @error('is_active')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div
                            id="service-config"
                            class="col-12 mb-3 {{ \App\Support\ItemOptions::isService(old('item_type', $item->item_type)) ? '' : 'd-none' }}"
                        >
                            <div class="alert alert-light border mb-0">
                                <h5 class="mb-3">
                                    <i class="bi bi-calendar2-check me-1"></i>
                                    Pengaturan Jadwal Jasa Rias
                                </h5>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="service_pricing_type" class="form-label">
                                            Dasar Harga
                                        </label>
                                        <select
                                            name="service_pricing_type"
                                            id="service_pricing_type"
                                            class="form-select @error('service_pricing_type') is-invalid @enderror"
                                        >
                                            @foreach($servicePricingOptions as $value => $label)
                                                <option value="{{ $value }}" @selected(old('service_pricing_type', $item->service_pricing_type ?: 'per_person') === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('service_pricing_type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label for="service_duration_minutes" class="form-label">
                                            Durasi Layanan
                                        </label>
                                        <div class="input-group">
                                            <input
                                                type="number"
                                                name="service_duration_minutes"
                                                id="service_duration_minutes"
                                                min="15"
                                                max="720"
                                                step="15"
                                                value="{{ old('service_duration_minutes', $item->service_duration_minutes ?: 90) }}"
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
                                            Kapasitas per Slot
                                        </label>
                                        <div class="input-group">
                                            <input
                                                type="number"
                                                name="service_slot_capacity"
                                                id="service_slot_capacity"
                                                min="1"
                                                max="100"
                                                value="{{ old('service_slot_capacity', $item->service_slot_capacity ?: 1) }}"
                                                class="form-control @error('service_slot_capacity') is-invalid @enderror"
                                            >
                                            <span class="input-group-text">orang</span>
                                        </div>
                                        @error('service_slot_capacity')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea name="description" id="description" rows="4"
                                      class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 mb-3">
                            <label for="img" class="form-label">Gambar Item</label>
                            <input type="file" name="img" id="img"
                                   class="form-control @error('img') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.webp">
                            @error('img')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">JPG, PNG, atau WEBP maksimal 5 MB.</small>
                        </div>

                        @if($item->img)
                            <div class="col-12 mb-4">
                                <label class="form-label">Gambar Saat Ini</label>
                                <div>
                                    <img src="{{ $item->image_url }}"
                                         alt="{{ $item->name }}"
                                         width="120"
                                         style="border-radius: 12px; object-fit: cover;"
                                         loading="lazy"
                                         decoding="async"
                                         onerror="this.onerror=null;this.src='{{ asset('img_item_upload/default.jpg') }}';">
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Update
                        </button>
                        <a href="{{ route('items.index') }}" class="btn btn-light-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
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
});
</script>
@endsection
