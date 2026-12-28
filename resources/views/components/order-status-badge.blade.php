{{-- <x-order-status-badge :status="$order->status" /> --}}
@props(['status'])
@php
    $map = [
        'paid' => ['success', __('Lunas')],
        'pending' => ['warning', __('Menunggu')],
        'cancelled' => ['danger', __('Dibatalkan')],
        'refunded' => ['info', __('Refund')],
    ];
    [$color, $label] = $map[$status] ?? ['secondary', ucfirst((string) $status)];
@endphp
<span {{ $attributes->merge(['class' => 'badge rounded-pill bg-'.$color.'-100 text-'.$color.'-600']) }}>{{ $label }}</span>
