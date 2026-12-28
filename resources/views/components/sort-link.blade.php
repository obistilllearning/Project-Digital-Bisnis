{{-- <x-sort-link column="price">Harga</x-sort-link> — memakai query ?sort=price&direction=asc --}}
@props(['column'])
@php
    $current = request('sort');
    $direction = request('direction') === 'desc' ? 'desc' : 'asc';
    $isActive = $current === $column;
    $nextDirection = $isActive && $direction === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]);
    $iconName = $isActive ? ($direction === 'asc' ? 'sort-up' : 'sort-down') : 'sort';
@endphp
<a href="{{ $url }}" {{ $attributes->merge(['class' => 'sort-link text-decoration-none '.($isActive ? 'text-primary fw-semibold' : 'text-reset')]) }}>
    {{ $slot }} <i class="fas fa-{{ $iconName }} small {{ $isActive ? '' : 'opacity-50' }}"></i>
</a>
