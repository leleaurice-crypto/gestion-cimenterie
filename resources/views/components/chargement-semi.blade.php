@props(['semi', 'detaille' => false])

{{-- Chargement d'un semi : sacs commandés / sacs chargés, par type de ciment --}}
@if(! $semi->chargementRenseigne())
    <span class="badge-statut livraison-sans_date" title="Types et quantités transportés non renseignés">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>À compléter
    </span>
@else
    <div {{ $attributes->merge(['class' => 'd-flex flex-column gap-1']) }}>
        @foreach(['32', '42'] as $type)
            @if($semi->{'ciment'.$type})
                @php
                    $charge = $semi->quantiteChargee($type);
                    $commande = $semi->quantiteCommandee($type);
                    $taux = $charge > 0 ? min(100, (int) round($commande / $charge * 100)) : 0;
                @endphp
                <div class="small" style="min-width: 150px">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="badge-ciment ciment-{{ $type }}">{{ $type === '32' ? '32.5' : '42.5' }}</span>
                        <span class="tabular-nums">{{ format_nombre($commande) }} / {{ format_nombre($charge) }}</span>
                    </div>
                    <div class="progress mt-1" style="height:4px" role="progressbar" aria-label="Sacs commandés" aria-valuenow="{{ $taux }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $taux >= 100 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $taux }}%"></div>
                    </div>
                    @if($detaille)
                        <div class="text-secondary mt-1">Reste : {{ format_nombre($charge - $commande) }} sac(s)</div>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
@endif
