{{-- <x-loading-skeleton rows="4" height="18" /> --}}
@props(['rows' => 3, 'height' => 16])
<div {{ $attributes->merge(['class' => 'skeleton-wrap']) }} aria-busy="true" aria-label="{{ __('Memuat...') }}">
    @for ($i = 0; $i < (int) $rows; $i++)
        <div class="skeleton mb-2" style="height:{{ (int) $height }}px; width:{{ $i === (int) $rows - 1 ? '60' : '100' }}%"></div>
    @endfor
</div>
