@php
    /*
    |--------------------------------------------------------------------------
    | Persiapan data form
    |--------------------------------------------------------------------------
    */

    $rule = isset($recommendationRule)
        ? $recommendationRule
        : null;

    $isEdit = !is_null($rule);

    $bundleList = collect($bundles ?? []);

    /*
     * Nilai yang sedang dipilih.
     */
    $selectedBundle = (string) old(
        'bundle_id',
        $isEdit ? $rule->bundle_id : ''
    );

    $selectedJenisAcara = (string) (\App\Support\RentalOptions::canonicalJenisAcara(old(
        'jenis_acara',
        $isEdit ? $rule->jenis_acara : ''
    ), true) ?? '');

    $selectedKategoriAdat = (string) (\App\Support\RentalOptions::canonicalKategoriAdat(old(
        'kategori_adat',
        $isEdit ? $rule->kategori_adat : ''
    ), true) ?? '');

    $selectedGender = (string) (\App\Support\RentalOptions::canonicalGender(old(
        'gender',
        $isEdit ? $rule->gender : ''
    ), true) ?? '');

    $defaultButuhRias = '';

    if (
        $isEdit
        && !is_null($rule->butuh_rias)
    ) {
        $defaultButuhRias =
            (string) (int) $rule->butuh_rias;
    }

    $selectedButuhRias = (string) old(
        'butuh_rias',
        $defaultButuhRias
    );

    $selectedBudget = (string) (\App\Support\RentalOptions::canonicalBudget(old(
        'budget',
        $isEdit ? $rule->budget : ''
    ), true) ?? '');

    $selectedStatus = (string) old(
        'is_active',
        $isEdit
            ? (int) $rule->is_active
            : 1
    );

    $selectedPriority = old(
        'priority',
        $isEdit
            ? $rule->priority
            : 100
    );

    /*
     * Nilai lama/current tetap ditambahkan untuk kebutuhan edit,
     * sedangkan seluruh opsi baru berasal dari kontrak RentalOptions.
     */
    $jenisAcaraList = collect($jenisAcaraOptions ?? [])
        ->push($selectedJenisAcara)
        ->filter()
        ->unique()
        ->values();

    $kategoriAdatList = collect($kategoriAdatOptions ?? [])
        ->push($selectedKategoriAdat)
        ->filter()
        ->unique()
        ->values();

    $kategoriAdatRelevantEventList = collect(
        $kategoriAdatRelevantEvents ?? []
    )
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

<div class="row">
    {{-- PETUNJUK --}}
    <div class="col-12 mb-4">
        <div class="alert alert-info mb-0">
            <div class="d-flex gap-3">
                <i class="bi bi-info-circle fs-4"></i>

                <div>
                    <strong>
                        Petunjuk Rule IF-THEN
                    </strong>

                    <div class="small mt-1">
                        Pilih kondisi yang harus dipenuhi oleh customer.
                        Kondisi yang dikosongkan berlaku untuk semua
                        nilai atau wildcard.
                    </div>

                    <div class="small mt-1">
                        Apabila seluruh kondisi dikosongkan, rule menjadi
                        <strong>ELSE</strong>. Untuk rule ELSE, pilih
                        <strong>Paket Custom</strong> sebagai output.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- IDENTITAS RULE --}}
    <div class="col-12">
        <h6 class="fw-bold mb-3">
            1. Identitas Rule
        </h6>
    </div>

    <div class="col-md-6 mb-3">
        <label
            for="rule_code"
            class="form-label"
        >
            Kode Rule
        </label>

        <input
            type="text"
            name="rule_code"
            id="rule_code"
            maxlength="255"
            class="form-control @error('rule_code') is-invalid @enderror"
            value="{{ old(
                'rule_code',
                $isEdit ? $rule->rule_code : ''
            ) }}"
            placeholder="Kosongkan agar dibuat otomatis"
            autocomplete="off"
        >

        @error('rule_code')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Contoh: RULE-PENGANTIN-JAWA-RIAS.
        </small>
    </div>

    <div class="col-md-6 mb-3">
        <label
            for="rule_name"
            class="form-label"
        >
            Nama Rule
            <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="rule_name"
            id="rule_name"
            maxlength="255"
            class="form-control @error('rule_name') is-invalid @enderror"
            value="{{ old(
                'rule_name',
                $isEdit ? $rule->rule_name : ''
            ) }}"
            placeholder="Contoh: Pernikahan Jawa dengan Rias"
            autocomplete="off"
            required
        >

        @error('rule_name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror
    </div>

    {{-- OUTPUT BUNDLE --}}
    <div class="col-12 mb-4">
        <label
            for="bundle_id"
            class="form-label"
        >
            Output Paket Bundling
            <span class="text-danger">*</span>
        </label>

        <select
            name="bundle_id"
            id="bundle_id"
            class="form-select @error('bundle_id') is-invalid @enderror"
            required
        >
            <option value="">
                Pilih paket sebagai hasil rekomendasi
            </option>

            @foreach($bundleList as $bundle)
                @php
                    $bundleActive = (bool) (
                        $bundle->is_active ?? false
                    );
                @endphp

                <option
                    value="{{ $bundle->id }}"
                    {{ $selectedBundle === (string) $bundle->id
                        ? 'selected'
                        : '' }}
                >
                    {{ $bundle->bundle_name }}

                    — Rp{{ number_format(
                        (float) ($bundle->price ?? 0),
                        0,
                        ',',
                        '.'
                    ) }}

                    @if(!$bundleActive)
                        — Bundle Nonaktif
                    @endif
                </option>
            @endforeach
        </select>

        @error('bundle_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        @if($bundleList->isEmpty())
            <small class="text-danger d-block mt-2">
                Belum terdapat paket bundling aktif.
                Tambahkan atau aktifkan bundle terlebih dahulu.
            </small>
        @else
            <small class="text-muted">
                Bundle yang dipilih merupakan output atau bagian THEN.
            </small>
        @endif
    </div>

    {{-- KONDISI IF --}}
    <div class="col-12 mt-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h6 class="fw-bold mb-0">
                2. Kondisi IF
            </h6>

            <span class="badge bg-light text-dark border">
                Lima kondisi utama
            </span>
        </div>
    </div>

    {{-- JENIS ACARA --}}
    <div class="col-md-6 mb-3">
        <label
            for="rule_jenis_acara"
            class="form-label"
        >
            Jenis Acara
        </label>

        <select
            name="jenis_acara"
            id="rule_jenis_acara"
            class="form-select @error('jenis_acara') is-invalid @enderror"
        >
            <option value="">
                Semua jenis acara
            </option>

            @foreach($jenisAcaraList as $jenisAcara)
                <option
                    value="{{ $jenisAcara }}"
                    {{ $selectedJenisAcara === (string) $jenisAcara
                        ? 'selected'
                        : '' }}
                >
                    {{ $jenisAcara }}
                </option>
            @endforeach
        </select>

        @error('jenis_acara')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Kosong berarti rule berlaku untuk semua jenis acara.
        </small>
    </div>

    {{-- KATEGORI ADAT --}}
    <div
        id="ruleKategoriAdatGroup"
        class="col-md-6 mb-3 {{ $kategoriAdatIsRelevant ? '' : 'd-none' }}"
    >
        <label
            for="rule_kategori_adat"
            class="form-label"
        >
            Kategori Adat
        </label>

        <select
            name="kategori_adat"
            id="rule_kategori_adat"
            class="form-select @error('kategori_adat') is-invalid @enderror"
            {{ $kategoriAdatIsRelevant ? '' : 'disabled' }}
        >
            <option value="">
                Semua kategori adat
            </option>

            @foreach($kategoriAdatList as $kategoriAdat)
                <option
                    value="{{ $kategoriAdat }}"
                    {{ $selectedKategoriAdat === (string) $kategoriAdat
                        ? 'selected'
                        : '' }}
                >
                    {{ $kategoriAdat }}
                </option>
            @endforeach
        </select>

        @error('kategori_adat')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Kosong berarti rule berlaku untuk semua kategori adat.
            Field hanya dipakai untuk
            {{ $kategoriAdatRelevantEventList->implode(', ') }}.
        </small>
    </div>

    {{-- GENDER --}}
    <div
        id="ruleGenderGroup"
        class="col-md-4 mb-3 {{ $genderIsRelevant ? '' : 'd-none' }}"
    >
        <label
            for="rule_gender"
            class="form-label"
        >
            Gender
        </label>

        <select
            name="gender"
            id="rule_gender"
            class="form-select @error('gender') is-invalid @enderror"
            {{ $genderIsRelevant ? '' : 'disabled' }}
        >
            <option
                value=""
                {{ $selectedGender === '' ? 'selected' : '' }}
            >
                Semua gender
            </option>

            @foreach($genderOptions as $option)
                <option value="{{ $option }}" {{ $selectedGender === $option ? 'selected' : '' }}>
                    {{ $option }}
                </option>
            @endforeach
        </select>

        @error('gender')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Gender dipakai pada rule
            {{ $genderRelevantEventList->implode(', ') }}.
        </small>
    </div>

    {{-- KEBUTUHAN RIAS --}}
    <div
        id="ruleButuhRiasGroup"
        class="col-md-4 mb-3 {{ $butuhRiasIsRelevant ? '' : 'd-none' }}"
    >
        <label
            for="rule_butuh_rias"
            class="form-label"
        >
            Kebutuhan Rias
        </label>

        <select
            name="butuh_rias"
            id="rule_butuh_rias"
            class="form-select @error('butuh_rias') is-invalid @enderror"
            {{ $butuhRiasIsRelevant ? '' : 'disabled' }}
        >
            <option
                value=""
                {{ $selectedButuhRias === '' ? 'selected' : '' }}
            >
                Semua kebutuhan
            </option>

            <option
                value="1"
                {{ $selectedButuhRias === '1' ? 'selected' : '' }}
            >
                Ya, membutuhkan rias
            </option>

            <option
                value="0"
                {{ $selectedButuhRias === '0' ? 'selected' : '' }}
            >
                Tidak membutuhkan rias
            </option>
        </select>

        @error('butuh_rias')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Kebutuhan rias dipakai pada rule
            {{ $butuhRiasRelevantEventList->implode(', ') }}.
        </small>
    </div>

    {{-- BUDGET --}}
    <div class="col-md-4 mb-3">
        <label
            for="budget"
            class="form-label"
        >
            Budget
        </label>

        <select
            name="budget"
            id="budget"
            class="form-select @error('budget') is-invalid @enderror"
        >
            <option
                value=""
                {{ $selectedBudget === '' ? 'selected' : '' }}
            >
                Semua kategori budget
            </option>

            @foreach($budgetOptions as $option)
                <option value="{{ $option }}" {{ $selectedBudget === $option ? 'selected' : '' }}>
                    {{ $option }}
                </option>
            @endforeach
        </select>

        @error('budget')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Kosong berarti berlaku untuk seluruh kategori budget.
        </small>
    </div>

    {{-- PENGATURAN RULE --}}
    <div class="col-12 mt-3">
        <h6 class="fw-bold mb-3">
            3. Pengaturan Rule
        </h6>
    </div>

    {{-- PRIORITAS --}}
    <div class="col-md-6 mb-3">
        <label
            for="priority"
            class="form-label"
        >
            Prioritas
            <span class="text-danger">*</span>
        </label>

        <input
            type="number"
            name="priority"
            id="priority"
            min="1"
            max="999999"
            class="form-control @error('priority') is-invalid @enderror"
            value="{{ $selectedPriority }}"
            required
        >

        @error('priority')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Untuk rule dengan jumlah kondisi sama, angka lebih
            kecil diperiksa lebih dahulu. Rule ELSE disarankan
            memakai prioritas besar, misalnya 999.
        </small>
    </div>

    {{-- STATUS --}}
    <div class="col-md-6 mb-3">
        <label
            for="is_active"
            class="form-label"
        >
            Status Rule
            <span class="text-danger">*</span>
        </label>

        <select
            name="is_active"
            id="is_active"
            class="form-select @error('is_active') is-invalid @enderror"
            required
        >
            <option
                value="1"
                {{ $selectedStatus === '1' ? 'selected' : '' }}
            >
                Aktif
            </option>

            <option
                value="0"
                {{ $selectedStatus === '0' ? 'selected' : '' }}
            >
                Tidak Aktif
            </option>
        </select>

        @error('is_active')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <small class="text-muted">
            Hanya rule aktif yang dipakai oleh sistem rekomendasi.
        </small>
    </div>

    {{-- CATATAN --}}
    <div class="col-12 mb-4">
        <label
            for="notes"
            class="form-label"
        >
            Catatan Rule
        </label>

        <textarea
            name="notes"
            id="notes"
            rows="4"
            maxlength="5000"
            class="form-control @error('notes') is-invalid @enderror"
            placeholder="Contoh: IF acara Pernikahan AND adat Jawa AND membutuhkan rias THEN Paket Pengantin Jawa."
        >{{ old(
            'notes',
            $isEdit ? $rule->notes : ''
        ) }}</textarea>

        @error('notes')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const jenisAcara = document.getElementById('rule_jenis_acara');
    const kategoriAdat = document.getElementById('rule_kategori_adat');
    const kategoriAdatGroup = document.getElementById(
        'ruleKategoriAdatGroup'
    );
    const gender = document.getElementById('rule_gender');
    const genderGroup = document.getElementById('ruleGenderGroup');
    const butuhRias = document.getElementById('rule_butuh_rias');
    const butuhRiasGroup = document.getElementById(
        'ruleButuhRiasGroup'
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

    function syncRuleFields() {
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

    jenisAcara?.addEventListener('change', syncRuleFields);
    syncRuleFields();
});
</script>

<div class="d-flex flex-column flex-sm-row gap-2">
    <button
        type="submit"
        class="btn btn-primary"
        {{ $bundleList->isEmpty() ? 'disabled' : '' }}
    >
        <i class="bi bi-check-circle me-1"></i>

        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Rule' }}
    </button>

    <a
        href="{{ route('recommendation-rules.index') }}"
        class="btn btn-light-secondary"
    >
        Batal
    </a>
</div>
