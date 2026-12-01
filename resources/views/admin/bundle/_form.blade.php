@php
    $editing = filled($bundle);
    $bundleItems = $editing ? collect($bundle->bundleItems) : collect();
    $bundleItemMap = $bundleItems->keyBy('item_id');
    $selectedItems = collect(old('bundle_items', $bundleItems->pluck('item_id')->all()))
        ->map(fn ($id) => (int) $id);
    $selectedJenisAcara = (string) old('jenis_acara', $bundle?->jenis_acara);
    $kategoriAdatRelevantEventList = collect($kategoriAdatRelevantEvents ?? [])
        ->filter()
        ->unique()
        ->values();
    $genderRelevantEventList = collect($genderRelevantEvents ?? [])
        ->filter()
        ->unique()
        ->values();
    $butuhRiasRelevantEventList = collect($butuhRiasRelevantEvents ?? [])
        ->filter()
        ->unique()
        ->values();
    $kategoriAdatIsRelevant = $kategoriAdatRelevantEventList
        ->contains($selectedJenisAcara);
    $genderIsRelevant = $genderRelevantEventList
        ->contains($selectedJenisAcara);
    $butuhRiasIsRelevant = $butuhRiasRelevantEventList
        ->contains($selectedJenisAcara);
@endphp

<div class="card mb-4">
    <div class="card-header"><h4 class="card-title mb-0">Informasi Paket</h4></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama Paket <span class="text-danger">*</span></label>
                <input name="bundle_name" class="form-control" value="{{ old('bundle_name', $bundle?->bundle_name) }}" required>
                @error('bundle_name')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Kode Paket <span class="text-danger">*</span></label>
                <input name="bundle_code" class="form-control text-uppercase" value="{{ old('bundle_code', $bundle?->bundle_code) }}" placeholder="WEDDING_JAVA_COMPLETE" required>
                @error('bundle_code')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Kategori Paket <span class="text-danger">*</span></label>
                <select name="package_category" class="form-select" required>
                    @foreach($packageCategoryOptions as $option)
                        <option value="{{ $option }}" @selected(old('package_category', $bundle?->package_category) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Jenis Acara</label>
                <select name="jenis_acara" id="bundle_jenis_acara" class="form-select">
                    <option value="">Semua acara</option>
                    @foreach($jenisAcaraOptions as $option)
                        <option value="{{ $option }}" @selected($selectedJenisAcara === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div
                id="bundleKategoriAdatGroup"
                class="col-md-4 {{ $kategoriAdatIsRelevant ? '' : 'd-none' }}"
            >
                <label class="form-label">Kategori Adat</label>
                <select
                    name="kategori_adat"
                    id="bundle_kategori_adat"
                    class="form-select"
                    {{ $kategoriAdatIsRelevant ? '' : 'disabled' }}
                >
                    <option value="">Semua adat</option>
                    @foreach($kategoriAdatOptions as $option)
                        <option value="{{ $option }}" @selected(old('kategori_adat', $bundle?->kategori_adat) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div
                id="bundleGenderGroup"
                class="col-md-4 {{ $genderIsRelevant ? '' : 'd-none' }}"
            >
                <label class="form-label">Target Gender</label>
                <select
                    name="gender"
                    id="bundle_gender"
                    class="form-select"
                    {{ $genderIsRelevant ? '' : 'disabled' }}
                >
                    @foreach($genderOptions as $option)
                        <option value="{{ $option }}" @selected(old('gender', $bundle?->gender ?? 'Tidak Ditentukan') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div
                id="bundleButuhRiasGroup"
                class="col-md-4 {{ $butuhRiasIsRelevant ? '' : 'd-none' }}"
            >
                <label class="form-label">Jasa Rias <span class="text-danger">*</span></label>
                <select
                    name="butuh_rias"
                    id="bundle_butuh_rias"
                    class="form-select"
                    {{ $butuhRiasIsRelevant ? 'required' : 'disabled' }}
                >
                    <option value="1" @selected((string) old('butuh_rias', (int) ($bundle?->butuh_rias ?? true)) === '1')>Tersedia</option>
                    <option value="0" @selected((string) old('butuh_rias', (int) ($bundle?->butuh_rias ?? true)) === '0')>Tidak tersedia</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kategori Budget</label>
                <select name="budget_category" class="form-select">
                    <option value="">Tidak dibatasi</option>
                    @foreach($budgetOptions as $option)
                        <option value="{{ $option }}" @selected(old('budget_category', $bundle?->budget_category) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Harga <span class="text-danger">*</span></label>
                <input type="number" name="price" min="0" step="1" class="form-control" value="{{ old('price', $bundle?->price ?? 0) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Deposit <span class="text-danger">*</span></label>
                <input type="number" name="deposit" min="0" step="1" class="form-control" value="{{ old('deposit', $bundle?->deposit ?? 0) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Durasi Termasuk (hari) <span class="text-danger">*</span></label>
                <input type="number" name="rental_duration_days" min="1" max="365" class="form-control" value="{{ old('rental_duration_days', $bundle?->rental_duration_days ?? 1) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Paket Custom</label>
                <select name="is_custom" class="form-select" required>
                    <option value="0" @selected((string) old('is_custom', (int) ($bundle?->is_custom ?? false)) === '0')>Tidak</option>
                    <option value="1" @selected((string) old('is_custom', (int) ($bundle?->is_custom ?? false)) === '1')>Ya</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="is_active" class="form-select" required>
                    <option value="1" @selected((string) old('is_active', (int) ($bundle?->is_active ?? true)) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', (int) ($bundle?->is_active ?? true)) === '0')>Tidak Aktif</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Gambar</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                @if($bundle?->image_path)
                    <small class="text-muted">Gambar saat ini: {{ $bundle->image_path }}</small>
                @endif
            </div>
            <div class="col-md-6">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" rows="4" class="form-control">{{ old('description', $bundle?->description) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Syarat dan Ketentuan</label>
                <textarea name="terms_conditions" rows="4" class="form-control">{{ old('terms_conditions', $bundle?->terms_conditions) }}</textarea>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const jenisAcara = document.getElementById('bundle_jenis_acara');
    const kategoriAdat = document.getElementById('bundle_kategori_adat');
    const kategoriAdatGroup = document.getElementById(
        'bundleKategoriAdatGroup'
    );
    const gender = document.getElementById('bundle_gender');
    const genderGroup = document.getElementById('bundleGenderGroup');
    const butuhRias = document.getElementById('bundle_butuh_rias');
    const butuhRiasGroup = document.getElementById(
        'bundleButuhRiasGroup'
    );
    const kategoriAdatRelevantEvents = @json(
        $kategoriAdatRelevantEventList->all()
    );
    const genderRelevantEvents = @json(
        $genderRelevantEventList->all()
    );
    const butuhRiasRelevantEvents = @json(
        $butuhRiasRelevantEventList->all()
    );

    function syncBundleFields() {
        if (!jenisAcara || !kategoriAdat || !gender || !butuhRias) {
            return;
        }

        const adatRelevant = kategoriAdatRelevantEvents.includes(
            jenisAcara.value
        );
        const genderRelevant = genderRelevantEvents.includes(
            jenisAcara.value
        );
        const riasRelevant = butuhRiasRelevantEvents.includes(
            jenisAcara.value
        );

        kategoriAdatGroup?.classList.toggle('d-none', !adatRelevant);
        kategoriAdat.disabled = !adatRelevant;
        genderGroup?.classList.toggle('d-none', !genderRelevant);
        gender.disabled = !genderRelevant;
        butuhRiasGroup?.classList.toggle('d-none', !riasRelevant);
        butuhRias.disabled = !riasRelevant;

        if (!adatRelevant) {
            kategoriAdat.value = '';
        }
        if (!genderRelevant) {
            gender.value = '';
        }
        if (!riasRelevant) {
            butuhRias.value = '';
        }
    }

    jenisAcara?.addEventListener('change', syncBundleFields);
    syncBundleFields();
});
</script>

<div class="card">
    <div class="card-header">
        <h4 class="card-title mb-1">Isi Paket <span class="text-danger">*</span></h4>
        <small class="text-muted">Item fisik wajib memiliki varian aktif agar dapat direkomendasikan dan dipesan.</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead><tr><th>Pilih</th><th>Item</th><th>Jenis</th><th>Stok/Varian</th><th>Qty</th><th>Sifat</th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    @php
                        $existing = $bundleItemMap->get($item->id);
                        $variantCount = $item->itemVariants->where('is_active', true)->count();
                    @endphp
                    <tr>
                        <td><input class="form-check-input" type="checkbox" name="bundle_items[]" value="{{ $item->id }}" @checked($selectedItems->contains($item->id))></td>
                        <td><strong>{{ $item->name }}</strong><br><small class="text-muted">{{ $item->category->cat_name ?? '-' }}</small></td>
                        <td>{{ \App\Support\ItemOptions::label($item->item_type) }}</td>
                        <td>{{ \App\Support\ItemOptions::isService($item->item_type) ? 'Layanan' : $variantCount . ' varian aktif' }}</td>
                        <td><input type="number" name="item_quantities[{{ $item->id }}]" min="1" max="9999" class="form-control form-control-sm" value="{{ old("item_quantities.{$item->id}", $existing?->quantity ?? 1) }}"></td>
                        <td>
                            <select name="item_required[{{ $item->id }}]" class="form-select form-select-sm">
                                <option value="1" @selected((string) old("item_required.{$item->id}", (int) ($existing?->is_required ?? true)) === '1')>Wajib</option>
                                <option value="0" @selected((string) old("item_required.{$item->id}", (int) ($existing?->is_required ?? true)) === '0')>Opsional</option>
                            </select>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada item aktif.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @error('bundle_items')<div class="text-danger small mb-3">{{ $message }}</div>@enderror
        <button type="submit" class="btn btn-primary" data-submit-once>{{ $submitLabel }}</button>
        <a href="{{ route('bundles.index') }}" class="btn btn-light-secondary">Batal</a>
    </div>
</div>
