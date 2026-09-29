@props(['statut'])

@php
    $config = [
        'payee' => ['Payée', 'bi-check-circle-fill'],
        'partielle' => ['Partielle', 'bi-hourglass-split'],
        'impayee' => ['Impayée', 'bi-x-circle-fill'],
    ][$statut] ?? [$statut, 'bi-circle'];
@endphp

<span {{ $attributes->merge(['class' => 'badge-statut statut-'.$statut]) }}>
    <i class="bi {{ $config[1] }}" aria-hidden="true"></i>{{ $config[0] }}
</span>
