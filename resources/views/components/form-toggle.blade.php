{{--
    <x-form-toggle name="is_active" label="Aktif" :checked="$product->is_active ?? true" />
    Input hidden bernilai 0 memastikan nilai tetap terkirim saat switch dimatikan.
--}}
@props(['name', 'label' => null, 'checked' => false, 'value' => 1, 'help' => null])
@php
    $id = $attributes->get('id', $name);
    $isChecked = (bool) old($name, $checked);
@endphp
<div class="mb-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <div class="form-check form-switch">
        <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @checked($isChecked)
               {{ $attributes->except('id')->merge(['class' => 'form-check-input'.($errors->has($name) ? ' is-invalid' : '')]) }}>
        @if ($label)<label class="form-check-label" for="{{ $id }}">{{ $label }}</label>@endif
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($help)<small class="form-text text-muted">{{ $help }}</small>@endif
</div>
