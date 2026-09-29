@props(['libelle', 'valeur', 'icone', 'couleur' => 'primary', 'aide' => null, 'progression' => null, 'couleurProgression' => null])

<div {{ $attributes->merge(['class' => 'card stat-card']) }}>
    <div class="card-body">
        <div class="stat-card__icon icon-soft-{{ $couleur }}" aria-hidden="true">
            <i class="bi {{ $icone }}"></i>
        </div>
        <div class="flex-grow-1" style="min-width:0">
            <div class="stat-card__label">{{ $libelle }}</div>
            <div class="stat-card__value">{{ $valeur }}</div>
            @if($aide)
                <div class="stat-card__hint">{{ $aide }}</div>
            @endif
            @if(! is_null($progression))
                <div class="progress" role="progressbar" aria-label="{{ $libelle }}" aria-valuenow="{{ $progression }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-{{ $couleurProgression ?? $couleur }}" style="width: {{ $progression }}%"></div>
                </div>
            @endif
        </div>
    </div>
</div>
