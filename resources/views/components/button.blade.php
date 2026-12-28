{{--
    <x-button variant="primary" size="md" icon="save" type="submit">Simpan</x-button>
    <x-button href="{{ route('home') }}" variant="ghost" icon="arrow-left">Kembali</x-button>
    variant: primary|secondary|success|warning|danger|ghost · size: sm|md|lg · loading: bool
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'href' => null,
    'type' => 'submit',
    'loading' => false,
])
@php
    $classes = 'btn btn-'.$variant.($size !== 'md' ? ' btn-'.$size : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="fas fa-{{ $icon }} me-1"></i>@endif{{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($loading) {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
        @elseif ($icon)
            <i class="fas fa-{{ $icon }} me-1"></i>
        @endif{{ $slot }}
    </button>
@endif
