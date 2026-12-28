{{-- <x-form-select name="category_id" label="Kategori" :options="$categories->pluck('name','id')" placeholder="Pilih kategori" /> --}}
@props([
    'name', 'label' => null, 'options' => [], 'value' => null,
    'placeholder' => null, 'required' => false, 'help' => null,
])
@php
    $id = $attributes->get('id', $name);
    $selected = (string) old($name, $value);
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif
    <select id="{{ $id }}" name="{{ $name }}" @required($required)
            {{ $attributes->except('id')->merge(['class' => 'form-select'.($errors->has($name) ? ' is-invalid' : '')]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $key => $optionLabel)
            <option value="{{ $key }}" @selected($selected === (string) $key)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($help)<small class="form-text text-muted">{{ $help }}</small>@endif
</div>
