@props([
    'colspan',
    'message' => 'Belum ada data.',
    'description' => 'Data akan ditampilkan di sini setelah ditambahkan.',
])

@php
    $hasActiveFilter = collect(
        request()->except([
            'page',
            'per_page',
        ])
    )
        ->contains(fn ($value) => filled($value));
@endphp

<tr>
    <td colspan="{{ $colspan }}" class="text-center py-5">
        <div class="admin-table-empty">
            <span class="admin-table-empty__icon" aria-hidden="true">
                <i class="bi {{ $hasActiveFilter ? 'bi-search' : 'bi-inbox' }}"></i>
            </span>

            <h6 class="mt-3 mb-1">
                {{ $hasActiveFilter ? 'Data tidak ditemukan' : $message }}
            </h6>

            <p class="text-muted small mb-3">
                {{ $hasActiveFilter
                    ? 'Coba ubah kata kunci atau pilihan filter, lalu terapkan kembali.'
                    : $description }}
            </p>

            @if($hasActiveFilter)
                <a href="{{ url()->current() }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset filter
                </a>
            @elseif(trim((string) $slot) !== '')
                {{ $slot }}
            @endif
        </div>
    </td>
</tr>
