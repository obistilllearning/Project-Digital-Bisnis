{{--
    <x-sidebar-link route="product.index" icon="box-open">Produk</x-sidebar-link>
    Aktif otomatis untuk semua route dengan prefix yang sama (product.*).
    Tidak dirender kalau route belum ada atau show=false.
--}}
@props(['route', 'icon' => 'circle', 'show' => true, 'active' => null])
@php
    $pattern = $active ?? (str_contains($route, '.') ? \Illuminate\Support\Str::beforeLast($route, '.').'.*' : $route);
@endphp
@if ($show && Route::has($route))
    <li class="{{ request()->routeIs($route, $pattern) ? 'active' : '' }}">
        <a href="{{ route($route) }}" {{ $attributes->merge(['class' => 'nav-link']) }}>
            <i class="fas fa-{{ $icon }}"></i><span>{{ $slot }}</span>
        </a>
    </li>
@endif
