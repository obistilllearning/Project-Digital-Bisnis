{{--
    <x-button type="button" data-bs-toggle="modal" data-bs-target="#contoh">Buka</x-button>
    <x-modal id="contoh" title="Judul" size="lg" static>
        Isi modal
        <x-slot:footer><x-button variant="secondary" type="button" data-bs-dismiss="modal">Tutup</x-button></x-slot:footer>
    </x-modal>
--}}
@props(['id', 'title' => null, 'size' => null, 'static' => false])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-label" aria-hidden="true"
     @if ($static) data-bs-backdrop="static" data-bs-keyboard="false" @endif {{ $attributes }}>
    <div class="modal-dialog modal-dialog-centered {{ $size ? 'modal-'.$size : '' }}">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header">
                @isset($header)
                    {{ $header }}
                @else
                    <h5 class="modal-title fw-bold" id="{{ $id }}-label">{{ $title }}</h5>
                @endisset
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
