{{-- <x-empty-state icon="box-open" title="Belum ada produk" description="..." actionLabel="Tambah Produk" :actionUrl="route('product.create')" /> --}}
@props([
    'icon' => 'inbox', 'title' => null, 'description' => null,
    'actionLabel' => null, 'actionUrl' => null,
])
<div {{ $attributes->merge(['class' => 'text-center py-5 px-3']) }}>
    <div class="empty-state-icon mx-auto mb-3">
        <i class="fas fa-{{ $icon }} fa-2x"></i>
    </div>
    <h3 class="h6 fw-bold mb-1">{{ $title ?? __('Belum ada data') }}</h3>
    @if ($description)<p class="text-muted small mb-3 mx-auto" style="max-width:360px">{{ $description }}</p>@endif
    {{ $slot }}
    @if ($actionLabel && $actionUrl)
        <x-button :href="$actionUrl" icon="plus">{{ $actionLabel }}</x-button>
    @endif
</div>
