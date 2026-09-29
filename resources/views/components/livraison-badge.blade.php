@props(['semi'])

@php
    $config = [
        'livree' => ['Livré', 'bi-check2-circle'],
        'a_venir' => ['À venir', 'bi-clock'],
        'sans_date' => ['Sans date', 'bi-calendar-x'],
    ][$semi->statut_livraison];
@endphp

<span {{ $attributes->merge(['class' => 'badge-statut livraison-'.$semi->statut_livraison]) }}>
    <i class="bi {{ $config[1] }}" aria-hidden="true"></i>{{ $config[0] }}
</span>
