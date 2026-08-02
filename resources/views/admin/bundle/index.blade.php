@extends('admin.layouts.master')

@section('title', 'Data Bundle')

@section('content')
@php
    $bundleList = $bundles ?? collect();
@endphp

<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3>Data Bundle</h3>

            <p class="text-muted mb-0">
                Kelola paket bundling sebagai output sistem rekomendasi.
            </p>
        </div>

        <a
            href="{{ route('bundles.create') }}"
            class="btn btn-primary"
        >
            <i class="bi bi-plus-circle me-1"></i>
            Tambah Bundle
        </a>
    </div>
</div>

<div class="page-content">
    <section class="section">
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

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-1"></i>

                {{ session('error') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        @endif

        <div class="alert alert-info border-0">
            <div class="d-flex gap-3">
                <i class="bi bi-shield-check fs-4"></i>

                <div>
                    <strong>
                        Perlindungan data bundle
                    </strong>

                    <div class="small mt-1">
                        Bundle yang sudah dipakai oleh rule atau
                        transaksi tidak dihapus permanen. Bundle
                        tersebut hanya dinonaktifkan agar basis
                        pengetahuan dan riwayat transaksi tetap aman.
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h4 class="card-title mb-1">
                            Daftar Bundle
                        </h4>

                        <p class="text-muted small mb-0">
                            Rule rekomendasi dikelola melalui menu
                            <strong>Recommendation Rule</strong>.
                        </p>
                    </div>

                </div>
            </div>

            <div class="card-body">
                <x-admin.table-controls
                    :action="route('bundles.index')"
                    :paginator="$bundleList"
                    search-placeholder="Kode, nama, atau deskripsi bundle"
                    search-id="bundles-search"
                    per-page-id="bundles-per-page"
                    filter-id="bundles-filters"
                >
                    <div class="admin-table-filter-field">
                        <label for="bundles-category" class="form-label">
                            Kategori
                        </label>
                        <select
                            id="bundles-category"
                            name="package_category"
                            class="form-select"
                        >
                            <option value="">Semua kategori</option>
                            @foreach($packageCategoryOptions as $option)
                                <option
                                    value="{{ $option }}"
                                    @selected(request('package_category') === $option)
                                >
                                    {{ $option }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-table-filter-field">
                        <label for="bundles-type" class="form-label">
                            Jenis
                        </label>
                        <select
                            id="bundles-type"
                            name="is_custom"
                            class="form-select"
                        >
                            <option value="">Semua jenis</option>
                            <option value="0" @selected(request('is_custom') === '0')>
                                Paket biasa
                            </option>
                            <option value="1" @selected(request('is_custom') === '1')>
                                Paket custom
                            </option>
                        </select>
                    </div>

                    <div class="admin-table-filter-field">
                        <label for="bundles-status" class="form-label">
                            Status
                        </label>
                        <select
                            id="bundles-status"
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
                                    Kode dan Nama
                                </th>

                                <th>
                                    Isi Bundle
                                </th>

                                <th>
                                    Harga
                                </th>

                                <th>
                                    Penggunaan
                                </th>

                                <th>
                                    Jenis
                                </th>

                                <th>
                                    Status
                                </th>

                                <th style="width: 180px;">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($bundleList as $index => $bundle)
                                @php
                                    $itemCount =
                                        $bundle->bundleItems
                                            ->count();

                                    $ruleCount = (int) (
                                        $bundle
                                            ->recommendation_rules_count
                                        ?? 0
                                    );

                                    $activeRuleCount = (int) (
                                        $bundle
                                            ->active_recommendation_rules_count
                                        ?? 0
                                    );

                                    $orderCount = (int) (
                                        $bundle
                                            ->order_bundles_count
                                        ?? 0
                                    );

                                    $hasHistory =
                                        $ruleCount > 0
                                        || $orderCount > 0;

                                    $confirmMessage =
                                        $hasHistory
                                            ? 'Bundle sudah memiliki riwayat. Sistem tidak akan menghapus permanen, tetapi akan menonaktifkannya. Lanjutkan?'
                                            : 'Bundle belum pernah digunakan dan akan dihapus permanen. Lanjutkan?';
                                @endphp

                                <tr>
                                    <td>
                                        {{ $bundleList->firstItem() + $index }}
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            {{ $bundle->bundle_code ?? '-' }}
                                        </div>

                                        <div>
                                            {{ $bundle->bundle_name ?? '-' }}
                                        </div>

                                        @if($bundle->description)
                                            <small class="text-muted d-block mt-1">
                                                {{ \Illuminate\Support\Str::limit(
                                                    $bundle->description,
                                                    75
                                                ) }}
                                            </small>
                                        @endif
                                    </td>

                                    <td>
                                        @if($itemCount > 0)
                                            <span class="badge bg-light text-dark border mb-1">
                                                {{ $itemCount }} item
                                            </span>

                                            <div class="small text-muted">
                                                {{ $bundle->bundleItems
                                                    ->take(3)
                                                    ->map(
                                                        fn ($bundleItem) =>
                                                            $bundleItem
                                                                ->item
                                                                ->name
                                                            ?? null
                                                    )
                                                    ->filter()
                                                    ->implode(', ') }}

                                                @if($itemCount > 3)
                                                    ...
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-warning text-dark">
                                                Belum ada item
                                            </span>
                                        @endif
                                    </td>

                                    <td class="fw-semibold">
                                        Rp{{ number_format(
                                            (float) (
                                                $bundle->price
                                                ?? 0
                                            ),
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                        <small class="text-muted d-block">
                                            Deposit Rp{{ number_format((float) $bundle->deposit, 0, ',', '.') }}
                                            · {{ $bundle->rental_duration_days }} hari
                                        </small>
                                    </td>

                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge bg-light text-dark border align-self-start">
                                                {{ $ruleCount }} rule
                                            </span>

                                            @if($activeRuleCount > 0)
                                                <span class="badge bg-success align-self-start">
                                                    {{ $activeRuleCount }}
                                                    rule aktif
                                                </span>
                                            @endif

                                            <span class="badge bg-light text-dark border align-self-start">
                                                {{ $orderCount }} transaksi
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        @if((bool) $bundle->is_custom)
                                            <span class="badge bg-warning text-dark">
                                                Paket Custom
                                            </span>
                                        @else
                                            <span class="badge bg-primary">
                                                Paket Reguler
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if((bool) $bundle->is_active)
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
                                                    'bundles.edit',
                                                    $bundle->id
                                                ) }}"
                                                class="btn btn-sm btn-warning"
                                                title="Edit bundle"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            @if($activeRuleCount > 0)
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-secondary"
                                                    title="Bundle masih digunakan rule aktif"
                                                    disabled
                                                >
                                                    <i class="bi bi-lock"></i>
                                                </button>
                                            @else
                                                <form
                                                    action="{{ route(
                                                        'bundles.destroy',
                                                        $bundle->id
                                                    ) }}"
                                                    method="POST"
                                                    onsubmit='return confirm(@json($confirmMessage));'
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm {{ $hasHistory ? 'btn-secondary' : 'btn-danger' }}"
                                                        title="{{ $hasHistory ? 'Nonaktifkan bundle' : 'Hapus bundle' }}"
                                                    >
                                                        <i class="bi {{ $hasHistory ? 'bi-eye-slash' : 'bi-trash' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>

                                        @if($activeRuleCount > 0)
                                            <small class="text-danger d-block mt-1">
                                                Pindahkan atau nonaktifkan
                                                rule terlebih dahulu.
                                            </small>
                                        @elseif($hasHistory)
                                            <small class="text-muted d-block mt-1">
                                                Hanya dapat dinonaktifkan.
                                            </small>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <x-admin.table-empty
                                    colspan="8"
                                    message="Belum ada data bundle."
                                />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-admin.table-pagination :paginator="$bundleList" />
            </div>
        </div>
    </section>
</div>
@endsection
