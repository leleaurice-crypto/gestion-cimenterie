@props(['statut'])

{{-- Situation d'un bordereau auprès de la cimenterie (voir App\Services\CompteCimenterie) --}}
@php
    $config = [
        'solde' => ['Soldé', 'bi-check-circle-fill', 'statut-payee'],
        'partiel' => ['Partiel', 'bi-hourglass-split', 'statut-partielle'],
        'non_solde' => ['Non soldé', 'bi-x-circle-fill', 'statut-impayee'],
        'a_completer' => ['À compléter', 'bi-exclamation-circle', 'livraison-sans_date'],
    ][$statut] ?? [$statut, 'bi-circle', ''];
@endphp

<span {{ $attributes->merge(['class' => 'badge-statut '.$config[2]]) }}>
    <i class="bi {{ $config[1] }}" aria-hidden="true"></i>{{ $config[0] }}
</span>
