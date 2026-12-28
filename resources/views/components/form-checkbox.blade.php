{{-- <x-form-checkbox name="agree" label="Saya setuju" /> --}}
@props(['name', 'label' => null, 'checked' => false, 'value' => 1])
@php $id = $attributes->get('id', $name); @endphp
<div class="form-check mb-3">
    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked))
           {{ $attributes->except('id')->merge(['class' => 'form-check-input'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    @if ($label)<label class="form-check-label" for="{{ $id }}">{{ $label }}</label>@endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
