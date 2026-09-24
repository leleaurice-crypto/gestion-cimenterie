{{-- Carte chiffre clé : label, valeur, couleur (variable CSS), détail optionnel --}}
<div class="card kpi shadow-sm h-100" style="--kpi: {{ $couleur ?? '#0d6efd' }}">
    <div class="card-body py-3">
        <div class="kpi-label">{!! $label !!}</div>
        <div class="kpi-valeur">{{ $valeur }}</div>
        @isset($detail)
            <div class="kpi-detail">{{ $detail }}</div>
        @endisset
    </div>
</div>
