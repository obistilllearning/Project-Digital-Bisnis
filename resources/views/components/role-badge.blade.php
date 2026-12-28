{{-- <x-role-badge :role="$user->roles" /> — label & warna dari App\Enums\UserRole --}}
@props(['role'])
@php
    $enum = $role instanceof \App\Enums\UserRole ? $role : \App\Enums\UserRole::tryFrom((string) $role);
    $color = $enum?->badgeClass() ?? 'secondary';
    $label = $enum?->label() ?? ($role ? ucfirst((string) $role) : __('Tanpa peran'));
@endphp
<span {{ $attributes->merge(['class' => 'badge rounded-pill bg-'.$color.'-100 text-'.$color.'-600']) }}>{{ $label }}</span>
