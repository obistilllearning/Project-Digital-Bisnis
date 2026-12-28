{{-- <x-icon name="box" /> · <x-icon name="github" set="fab" /> --}}
@props(['name', 'set' => 'fas'])
<i {{ $attributes->merge(['class' => $set.' fa-'.$name]) }} aria-hidden="true"></i>
