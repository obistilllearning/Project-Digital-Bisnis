{{-- <x-form-textarea name="description" label="Deskripsi" rows="4" maxlength="500" counter /> --}}
@props([
    'name', 'label' => null, 'value' => null, 'placeholder' => null,
    'rows' => 3, 'required' => false, 'maxlength' => null,
    'counter' => false, 'help' => null,
])
@php
    $id = $attributes->get('id', $name);
    $text = old($name, $value);
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @if ($placeholder) placeholder="{{ $placeholder }}" @endif
              @if ($maxlength) maxlength="{{ $maxlength }}" @endif
              @required($required)
              @if ($counter) oninput="document.getElementById('{{ $id }}-counter').textContent=this.value.length" @endif
              {{ $attributes->except('id')->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }}>{{ $text }}</textarea>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="d-flex justify-content-between">
        <small class="form-text text-muted">{{ $help }}</small>
        @if ($counter)
            <small class="form-text text-muted">
                <span id="{{ $id }}-counter">{{ mb_strlen((string) $text) }}</span>@if ($maxlength)/{{ $maxlength }}@endif
            </small>
        @endif
    </div>
</div>
