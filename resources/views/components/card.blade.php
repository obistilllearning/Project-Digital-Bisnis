{{--
    <x-card title="Judul" subtitle="Keterangan">
        <x-slot:actions><x-button size="sm">Aksi</x-button></x-slot:actions>
        Isi kartu
    </x-card>
--}}
@props(['title' => null, 'subtitle' => null, 'noPadding' => false])
<div {{ $attributes->merge(['class' => 'card-clean mb-4'.($noPadding ? ' p-0' : '')]) }}>
    @if ($title || isset($actions))
        <div class="d-flex align-items-start justify-content-between gap-3 mb-3 {{ $noPadding ? 'p-3 pb-0' : '' }}">
            <div>
                @if ($title)<h2 class="h6 fw-bold mb-0">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="text-muted small mb-0">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)
                <div class="d-flex gap-2 flex-shrink-0">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    {{ $slot }}
</div>
