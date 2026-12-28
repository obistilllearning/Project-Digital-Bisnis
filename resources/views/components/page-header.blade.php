{{--
    <x-page-header title="Produk" subtitle="Kelola produk" :breadcrumbs="[...]">
        <x-slot:actions><x-button icon="plus">Tambah</x-button></x-slot:actions>
    </x-page-header>
--}}
@props(['title', 'subtitle' => null, 'breadcrumbs' => []])
<div {{ $attributes->merge(['class' => 'section-header flex-wrap gap-3']) }}>
    <div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p class="text-muted small mb-1">{{ $subtitle }}</p>@endif
        <x-breadcrumb :items="$breadcrumbs" />
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
