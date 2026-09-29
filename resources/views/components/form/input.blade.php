@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'aide' => null,
    'suffixe' => null,
    'prefixe' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $erreur = $errors->first($name);
    $groupe = $prefixe || $suffixe;
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>

    @if($groupe)<div class="input-group {{ $erreur ? 'has-validation' : '' }}">@endif
        @if($prefixe)<span class="input-group-text">{{ $prefixe }}</span>@endif

        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
               value="{{ old($name, $value) }}"
               @required($required)
               @if($erreur) aria-invalid="true" @endif
               @if($aide || $erreur) aria-describedby="{{ $id }}-aide" @endif
               {{ $attributes->merge(['class' => 'form-control'.($erreur ? ' is-invalid' : '')]) }}>

        @if($suffixe)<span class="input-group-text">{{ $suffixe }}</span>@endif

        @if($erreur)
            <div class="invalid-feedback" id="{{ $id }}-aide">{{ $erreur }}</div>
        @endif
    @if($groupe)</div>@endif

    @if($aide && ! $erreur)
        <div class="form-text" id="{{ $id }}-aide">{{ $aide }}</div>
    @endif
</div>
