@props(['name', 'label', 'value' => null, 'required' => false, 'aide' => null, 'rows' => 3, 'id' => null])

@php
    $id = $id ?? $name;
    $erreur = $errors->first($name);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @required($required)
              @if($erreur) aria-invalid="true" @endif
              {{ $attributes->merge(['class' => 'form-control'.($erreur ? ' is-invalid' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if($erreur)
        <div class="invalid-feedback">{{ $erreur }}</div>
    @elseif($aide)
        <div class="form-text">{{ $aide }}</div>
    @endif
</div>
