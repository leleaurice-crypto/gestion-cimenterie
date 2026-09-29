@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'required' => false,
    'placeholder' => 'Choisir…',
    'aide' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $erreur = $errors->first($name);
    $selection = (string) old($name, $value);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}"
            @required($required)
            @if($erreur) aria-invalid="true" @endif
            @if($aide || $erreur) aria-describedby="{{ $id }}-aide" @endif
            {{ $attributes->merge(['class' => 'form-select'.($erreur ? ' is-invalid' : '')]) }}>
        <option value="" @selected($selection === '') disabled>{{ $placeholder }}</option>
        @foreach($options as $valeur => $texte)
            <option value="{{ $valeur }}" @selected($selection === (string) $valeur)>{{ $texte }}</option>
        @endforeach
    </select>
    @if($erreur)
        <div class="invalid-feedback" id="{{ $id }}-aide">{{ $erreur }}</div>
    @elseif($aide)
        <div class="form-text" id="{{ $id }}-aide">{{ $aide }}</div>
    @endif
</div>
