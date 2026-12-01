@props([
    'active',
    'activeDescription' => 'Data digunakan oleh sistem.',
    'inactiveDescription' => 'Data tetap tersimpan, tetapi tidak digunakan oleh sistem.',
])

@php
    $isActive = (bool) $active;
    $label = $isActive ? 'Aktif' : 'Tidak Aktif';
    $description = $isActive
        ? $activeDescription
        : $inactiveDescription;
@endphp

<div class="d-flex flex-column align-items-start gap-1">
    <span
        {{ $attributes->class([
            'badge',
            'bg-success' => $isActive,
            'bg-secondary' => ! $isActive,
        ]) }}
    >
        <i class="bi {{ $isActive ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>
        {{ $label }}
    </span>

    <small class="text-muted">
        {{ $description }}
    </small>
</div>
