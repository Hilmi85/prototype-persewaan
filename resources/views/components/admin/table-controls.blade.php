@props([
    'action',
    'paginator',
    'searchPlaceholder' => 'Cari data...',
    'showSearch' => true,
    'filterId' => 'admin-table-filters',
])

@php
    $firstItem = method_exists($paginator, 'firstItem')
        ? $paginator->firstItem()
        : ($paginator->count() > 0 ? 1 : 0);
    $lastItem = method_exists($paginator, 'lastItem')
        ? $paginator->lastItem()
        : $paginator->count();
    $total = method_exists($paginator, 'total')
        ? $paginator->total()
        : $paginator->count();
    $activeFilterCount = collect(
        request()->except([
            'page',
            'per_page',
        ])
    )
        ->filter(fn ($value) => filled($value))
        ->count();
    $hasActiveFilter = $activeFilterCount > 0;
    $selectedPerPage = \App\Support\AdminTable::perPage(request());
@endphp

<div class="admin-table-tools mb-3">
    <div class="admin-table-tools__header">
        <div class="admin-table-tools__summary">
            <span class="admin-table-tools__icon" aria-hidden="true">
                <i class="bi bi-table"></i>
            </span>

            <div>
                <div class="fw-semibold text-body">
                    {{ number_format($total, 0, ',', '.') }} data
                </div>
                <div class="text-muted small">
                    Menampilkan {{ $firstItem ?: 0 }}-{{ $lastItem ?: 0 }}
                    dari {{ number_format($total, 0, ',', '.') }}
                </div>
            </div>

            @if($hasActiveFilter)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    <i class="bi bi-funnel-fill me-1"></i>
                    {{ $activeFilterCount }} filter aktif
                </span>
            @endif
        </div>

        <button
            type="button"
            class="btn btn-outline-primary btn-sm d-lg-none"
            data-bs-toggle="collapse"
            data-bs-target="#{{ $filterId }}"
            aria-expanded="{{ $hasActiveFilter ? 'true' : 'false' }}"
            aria-controls="{{ $filterId }}"
        >
            <i class="bi bi-funnel me-1"></i>
            Filter
            <i class="bi bi-chevron-down ms-1"></i>
        </button>
    </div>

    <div
        id="{{ $filterId }}"
        class="collapse d-lg-block admin-table-tools__body {{ $hasActiveFilter ? 'show' : '' }}"
    >
        <form action="{{ $action }}" method="GET">
            <div class="admin-table-filter-fields">
                @if($showSearch)
                    <div class="admin-table-filter-field admin-table-filter-search">
                        <label
                            for="{{ $attributes->get('search-id', 'table-search') }}"
                            class="form-label"
                        >
                            Pencarian
                        </label>

                        <div class="input-group">
                            <span class="input-group-text" aria-hidden="true">
                                <i class="bi bi-search"></i>
                            </span>
                            <input
                                type="search"
                                id="{{ $attributes->get('search-id', 'table-search') }}"
                                name="search"
                                class="form-control"
                                value="{{ request('search') }}"
                                placeholder="{{ $searchPlaceholder }}"
                            >
                        </div>
                    </div>
                @endif

                {{ $slot }}

                <div class="admin-table-filter-field admin-table-filter-per-page">
                    <label
                        for="{{ $attributes->get('per-page-id', 'table-per-page') }}"
                        class="form-label"
                    >
                        Baris per halaman
                    </label>
                    <select
                        id="{{ $attributes->get('per-page-id', 'table-per-page') }}"
                        name="per_page"
                        class="form-select"
                    >
                        @foreach(\App\Support\AdminTable::PER_PAGE_OPTIONS as $option)
                            <option
                                value="{{ $option }}"
                                @selected($selectedPerPage === $option)
                            >
                                {{ $option }} data
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="admin-table-filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i>
                        Terapkan
                    </button>

                    @if($hasActiveFilter || request()->has('per_page'))
                        <a href="{{ $action }}" class="btn btn-light border">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
