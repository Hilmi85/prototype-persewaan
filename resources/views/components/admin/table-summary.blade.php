@props([
    'paginator',
])

@php
    $firstItem = $paginator->firstItem() ?? 0;
    $lastItem = $paginator->lastItem() ?? 0;
@endphp

<div class="admin-table-inline-summary mb-3">
    <span>
        <i class="bi bi-table me-1"></i>
        Menampilkan
        <strong>{{ $firstItem }}-{{ $lastItem }}</strong>
        dari
        <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong>
        data
    </span>

    <span class="badge bg-light text-body border">
        {{ $paginator->perPage() }} per halaman
    </span>
</div>
