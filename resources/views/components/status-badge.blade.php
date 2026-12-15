@props(['status'])
@php
    $map = [
        'approved' => 'success', 'active' => 'success', 'available' => 'success', 'paid' => 'success', 'live' => 'success',
        'pending' => 'warning', 'reserved' => 'warning',
        'rejected' => 'danger', 'occupied' => 'danger', 'inactive' => 'secondary', 'deactivated' => 'danger',
        'released' => 'secondary',
    ];
    $key = strtolower((string) $status);
@endphp
<span {{ $attributes->merge(['class' => 'badge badge-soft-'.($map[$key] ?? 'secondary')]) }}>{{ ucfirst($status) }}</span>
