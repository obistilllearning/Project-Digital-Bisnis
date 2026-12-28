{{-- <x-stat-card label="Penjualan Hari Ini" value="Rp 1.250.000" icon="wallet" color="success" :delta="12.5" href="#" /> --}}
@props([
    'label', 'value', 'icon', 'color' => 'primary',
    'delta' => null, 'deltaLabel' => null, 'href' => null,
])
@php $wrap = $href ? 'a' : 'div'; @endphp
<{{ $wrap }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card-clean stat-card d-block text-decoration-none h-100']) }}>
    <div class="d-flex align-items-center">
        <div class="me-3 rounded-3 p-3 bg-{{ $color }}-100 text-{{ $color }}-600 flex-shrink-0">
            <i class="fas fa-{{ $icon }} fa-lg fa-fw"></i>
        </div>
        <div class="min-w-0">
            <div class="text-muted text-uppercase small fw-semibold">{{ $label }}</div>
            <div class="h4 fw-bold mb-0 text-body">{{ $value }}</div>
            @if ($delta !== null)
                <div class="small {{ $delta >= 0 ? 'text-success' : 'text-danger' }}">
                    <i class="fas fa-arrow-{{ $delta >= 0 ? 'up' : 'down' }}"></i>
                    {{ abs($delta) }}% {{ $deltaLabel ?? __('vs kemarin') }}
                </div>
            @endif
        </div>
    </div>
</{{ $wrap }}>
