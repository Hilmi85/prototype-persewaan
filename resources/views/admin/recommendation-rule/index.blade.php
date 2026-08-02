@extends('admin.layouts.master')

@section('title', 'Data Rule Rekomendasi')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | Persiapan data halaman
    |--------------------------------------------------------------------------
    */

    $ruleList = $rules ?? collect();

    $totalRules = (int) ($stats['total'] ?? 0);
    $activeRules = (int) ($stats['active'] ?? 0);
    $inactiveRules = (int) ($stats['inactive'] ?? 0);
    $defaultRules = (int) ($stats['default_active'] ?? 0);

@endphp

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3>Data Rule Rekomendasi</h3>

            <p class="text-muted mb-0">
                Kelola basis pengetahuan IF-THEN untuk rekomendasi
                paket bundling Quin Salon.
            </p>
        </div>

        <a
            href="{{ route('recommendation-rules.create') }}"
            class="btn btn-primary"
        >
            <i class="bi bi-plus-circle me-1"></i>
            Tambah Rule
        </a>
    </div>
</div>

<div class="page-content">
    <section class="section">
        {{-- PESAN BERHASIL --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-1"></i>

                {{ session('success') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        {{-- PESAN ERROR --}}
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-1"></i>

                {{ session('error') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        {{-- STATISTIK RULE --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted d-block mb-1">
                            Total Rule
                        </small>

                        <h3 class="mb-0">
                            {{ $totalRules }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted d-block mb-1">
                            Rule Aktif
                        </small>

                        <h3 class="text-success mb-0">
                            {{ $activeRules }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted d-block mb-1">
                            Rule Nonaktif
                        </small>

                        <h3 class="text-secondary mb-0">
                            {{ $inactiveRules }}
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted d-block mb-1">
                            Rule Default Aktif
                        </small>

                        <h3 class="{{ $defaultRules === 1 ? 'text-success' : 'text-warning' }} mb-0">
                            {{ $defaultRules }}
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        {{-- PERINGATAN RULE DEFAULT --}}
        @if($defaultRules === 0)
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-1"></i>

                Belum terdapat rule default aktif. Buat satu rule tanpa
                kondisi dan arahkan outputnya ke
                <strong>Paket Custom</strong>.
            </div>
        @elseif($defaultRules > 1)
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-1"></i>

                Ditemukan lebih dari satu rule default aktif.
                Nonaktifkan rule default yang berlebihan.
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h4 class="card-title mb-1">
                            Daftar Rule-Based Recommendation
                        </h4>

                        <p class="text-muted small mb-0">
                            Data rule terbaru ditampilkan lebih dahulu.
                            Nilai prioritas tetap digunakan oleh rule engine.
                        </p>
                    </div>

                </div>
            </div>

            <div class="card-body">
                <x-admin.table-controls
                    :action="route('recommendation-rules.index')"
                    :paginator="$ruleList"
                    search-placeholder="Kode, nama, kondisi, atau paket"
                    search-id="rules-search"
                    per-page-id="rules-per-page"
                    filter-id="rules-filters"
                >
                    <div class="admin-table-filter-field admin-table-filter-wide">
                        <label for="rules-bundle" class="form-label">
                            Output Paket
                        </label>
                        <select
                            id="rules-bundle"
                            name="bundle_id"
                            class="form-select"
                        >
                            <option value="">Semua paket</option>
                            @foreach($bundleFilters as $bundleFilter)
                                <option
                                    value="{{ $bundleFilter->id }}"
                                    @selected((int) request('bundle_id') === (int) $bundleFilter->id)
                                >
                                    {{ $bundleFilter->bundle_code }}
                                    — {{ $bundleFilter->bundle_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-table-filter-field">
                        <label for="rules-status" class="form-label">
                            Status
                        </label>
                        <select
                            id="rules-status"
                            name="is_active"
                            class="form-select"
                        >
                            <option value="">Semua status</option>
                            <option value="1" @selected(request('is_active') === '1')>
                                Aktif
                            </option>
                            <option value="0" @selected(request('is_active') === '0')>
                                Nonaktif
                            </option>
                        </select>
                    </div>
                </x-admin.table-controls>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">
                                    No.
                                </th>

                                <th>
                                    Kode dan Nama Rule
                                </th>

                                <th>
                                    Output Paket
                                </th>

                                <th>
                                    Kondisi IF
                                </th>

                                <th class="text-center">
                                    Prioritas
                                </th>

                                <th>
                                    Status
                                </th>

                                <th style="width: 150px;">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($ruleList as $index => $rule)
                                @php
                                    /*
                                     * Rule default adalah rule yang seluruh
                                     * kondisi IF-nya kosong/null.
                                     */
                                    $isDefaultRule =
                                        (
                                            is_null($rule->jenis_acara)
                                            || $rule->jenis_acara === ''
                                        )
                                        && (
                                            is_null($rule->kategori_adat)
                                            || $rule->kategori_adat === ''
                                        )
                                        && (
                                            is_null($rule->gender)
                                            || $rule->gender === ''
                                        )
                                        && is_null($rule->butuh_rias)
                                        && (
                                            is_null($rule->budget)
                                            || $rule->budget === ''
                                        );

                                    /*
                                     * Menghitung jumlah kondisi rule
                                     * yang benar-benar digunakan.
                                     */
                                    $specificity = collect([
                                        $rule->jenis_acara,
                                        $rule->kategori_adat,
                                        $rule->gender,
                                        $rule->butuh_rias,
                                        $rule->budget,
                                    ])->filter(function ($value) {
                                        return !is_null($value)
                                            && $value !== '';
                                    })->count();

                                    /*
                                     * Nomor baris aman untuk Collection
                                     * maupun paginator.
                                     */
                                    $rowNumber = $index + 1;

                                    if (
                                        method_exists($ruleList, 'firstItem')
                                        && $ruleList->firstItem()
                                    ) {
                                        $rowNumber =
                                            $ruleList->firstItem() + $index;
                                    }

                                    $bundle = $rule->bundle ?? null;
                                @endphp

                                <tr class="{{ !(bool) $rule->is_active ? 'opacity-75' : '' }}">
                                    <td>
                                        {{ $rowNumber }}
                                    </td>

                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <div>
                                                <span class="fw-semibold">
                                                    {{ $rule->rule_name }}
                                                </span>

                                                @if($isDefaultRule)
                                                    <span class="badge bg-warning text-dark ms-1">
                                                        ELSE
                                                    </span>
                                                @endif
                                            </div>

                                            <div>
                                                <span class="badge bg-light text-dark border">
                                                    {{ $rule->rule_code ?: 'Kode belum tersedia' }}
                                                </span>
                                            </div>

                                            @if(!empty($rule->notes))
                                                <small class="text-muted">
                                                    {{ \Illuminate\Support\Str::limit(
                                                        $rule->notes,
                                                        90
                                                    ) }}
                                                </small>
                                            @endif
                                        </div>
                                    </td>

                                    <td>
                                        @if($bundle)
                                            <div class="fw-semibold">
                                                {{ $bundle->bundle_name }}
                                            </div>

                                            <small class="text-muted">
                                                Rp{{ number_format(
                                                    (float) ($bundle->price ?? 0),
                                                    0,
                                                    ',',
                                                    '.'
                                                ) }}
                                            </small>

                                            <div class="mt-1">
                                                @if((bool) ($bundle->is_active ?? false))
                                                    <span class="badge bg-success">
                                                        Bundle aktif
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger">
                                                        Bundle nonaktif
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-danger">
                                                Bundle tidak ditemukan
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($isDefaultRule)
                                            <div class="alert alert-warning py-2 px-3 mb-0">
                                                <small>
                                                    ELSE: digunakan ketika tidak
                                                    ada rule utama yang cocok.
                                                </small>
                                            </div>
                                        @else
                                            <div class="d-flex flex-wrap gap-1">
                                                @if(!empty($rule->jenis_acara))
                                                    <span class="badge bg-light text-dark border">
                                                        Acara:
                                                        {{ $rule->jenis_acara }}
                                                    </span>
                                                @endif

                                                @if(!empty($rule->kategori_adat))
                                                    <span class="badge bg-light text-dark border">
                                                        Adat:
                                                        {{ $rule->kategori_adat }}
                                                    </span>
                                                @endif

                                                @if(!empty($rule->gender))
                                                    <span class="badge bg-light text-dark border">
                                                        Gender:
                                                        {{ $rule->gender }}
                                                    </span>
                                                @endif

                                                @if(!is_null($rule->butuh_rias))
                                                    <span class="badge bg-light text-dark border">
                                                        Rias:
                                                        {{ (bool) $rule->butuh_rias ? 'Ya' : 'Tidak' }}
                                                    </span>
                                                @endif

                                                @if(!empty($rule->budget))
                                                    <span class="badge bg-light text-dark border">
                                                        Budget:
                                                        {{ $rule->budget }}
                                                    </span>
                                                @endif
                                            </div>

                                            <small class="text-muted d-block mt-2">
                                                {{ $specificity }} dari 5 kondisi digunakan.
                                            </small>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">
                                            {{ $rule->priority }}
                                        </span>
                                    </td>

                                    <td>
                                        @if((bool) $rule->is_active)
                                            <span class="badge bg-success">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a
                                                href="{{ route(
                                                    'recommendation-rules.edit',
                                                    $rule->id
                                                ) }}"
                                                class="btn btn-sm btn-warning"
                                                title="Edit rule"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            @if((bool) $rule->is_active)
                                                <form
                                                    action="{{ route(
                                                        'recommendation-rules.destroy',
                                                        $rule->id
                                                    ) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Nonaktifkan rule ini? Data rule tetap tersimpan di database.')"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-secondary"
                                                        title="Nonaktifkan rule"
                                                    >
                                                        <i class="bi bi-power"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    action="{{ route(
                                                        'recommendation-rules.activate',
                                                        $rule->id
                                                    ) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Aktifkan kembali rule ini?')"
                                                >
                                                    @csrf
                                                    @method('PATCH')

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-success"
                                                        title="Aktifkan kembali rule"
                                                    >
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-admin.table-empty
                                    colspan="7"
                                    message="Belum ada rule rekomendasi."
                                    description="Tambahkan rule pertama untuk memulai basis pengetahuan."
                                >
                                    <a
                                        href="{{ route('recommendation-rules.create') }}"
                                        class="btn btn-primary btn-sm"
                                    >
                                        <i class="bi bi-plus-lg me-1"></i>
                                        Tambah Rule
                                    </a>
                                </x-admin.table-empty>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-admin.table-pagination :paginator="$ruleList" />

                <div class="alert alert-info mt-4 mb-0">
                    <strong>Catatan:</strong>

                    field kosong dianggap sebagai wildcard. Rule tanpa
                    kondisi berfungsi sebagai ELSE. Tombol nonaktifkan
                    tidak menghapus data rule dari database.
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
