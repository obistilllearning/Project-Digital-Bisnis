@php
    $map = [
        'live' => ['success', __('Berlaku')],
        'scheduled' => ['info', __('Terjadwal')],
        'expired' => ['secondary', __('Kedaluwarsa')],
        'inactive' => ['danger', __('Nonaktif')],
    ];
    [$c, $l] = $map[$status] ?? ['secondary', $status];
@endphp
<span class="badge rounded-pill bg-{{ $c }}-100 text-{{ $c }}-600">{{ $l }}</span>
