{{-- <x-plan-features :plan="$plan" /> --}}
@props(['plan'])
<ul {{ $attributes->merge(['class' => 'list-unstyled small mb-0']) }}>
    @foreach ($plan->highlights() as $line)
        <li class="mb-1"><i class="fas fa-check text-primary-600 me-2"></i>{{ $line }}</li>
    @endforeach
</ul>
