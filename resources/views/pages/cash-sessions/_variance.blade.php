{{-- Tampilkan selisih kas: 0 = seimbang (hijau), minus = kurang (merah), plus = lebih (kuning). --}}
@if (is_null($variance))
    <span class="text-muted small">{{ __('Tidak dihitung') }}</span>
@elseif ($variance === 0)
    <span class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>{{ __('Seimbang') }}</span>
@elseif ($variance < 0)
    <span class="text-danger fw-semibold" title="{{ __('Uang di laci kurang') }}">-{{ rupiah(abs($variance)) }}</span>
@else
    <span class="text-warning-600 fw-semibold" title="{{ __('Uang di laci lebih') }}">+{{ rupiah($variance) }}</span>
@endif
