{{-- <x-form-input name="name" label="Nama" required icon="user" help="Teks bantuan" /> --}}
@props([
    'name', 'label' => null, 'type' => 'text', 'value' => null,
    'placeholder' => null, 'required' => false, 'readonly' => false,
    'help' => null, 'icon' => null,
])
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif
    <div class="{{ $icon ? 'input-group has-validation' : '' }}">
        @if ($icon)
            <span class="input-group-text"><i class="fas fa-{{ $icon }}"></i></span>
        @endif
        <input type="{{ $type }}"
               id="{{ $id }}"
               name="{{ $name }}"
               @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
               @if ($placeholder) placeholder="{{ $placeholder }}" @endif
               @required($required)
               @readonly($readonly)
               {{ $attributes->except('id')->merge(['class' => 'form-control'.($hasError ? ' is-invalid' : '')]) }}>
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($help)<small class="form-text text-muted">{{ $help }}</small>@endif
</div>
