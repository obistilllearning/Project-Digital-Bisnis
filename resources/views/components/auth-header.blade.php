{{-- <x-auth-header subtitle="Masuk untuk melanjutkan" /> --}}
@props(['subtitle' => null])
<div {{ $attributes->merge(['class' => 'text-center mb-4']) }}>
    <img src="{{ asset('img/logo.svg') }}" alt="" style="height:48px" class="mb-3">
    <h2 class="h3 fw-bold mb-1">{{ config('app.name') }}</h2>
    @if ($subtitle)<p class="text-muted mb-0">{{ $subtitle }}</p>@endif
</div>
