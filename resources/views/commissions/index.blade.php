@extends('layouts.app')

@section('title', 'Privés')

@section('content')

<x-page-header titre="Privés" :sous-titre="'Caisse et commissions · '.request()->attributes->get('periodeCourante')->libelle"
               :fil="['Tableau de bord' => route('dashboard'), 'Privés' => null]" />

<div class="no-print">

{{-- Caisse : toutes périodes confondues --}}
<div class="card mb-4">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-wallet2 text-success" aria-hidden="true"></i> Ma caisse <span class="fw-normal text-secondary">(toutes périodes)</span></h2></div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <dl class="row money-summary mb-0">
                    <dt class="col-7">Encaissé auprès des clients<div class="small fw-normal">Paiements et avances reçus</div></dt>
                    <dd class="col-5 text-success"><x-money :montant="$caisse['encaisse']" /></dd>
                    <dt class="col-7">Versé à la cimenterie<div class="small fw-normal">Total des BV</div></dt>
                    <dd class="col-5">− <x-money :montant="$caisse['verse']" /></dd>
                    <dt class="col-7 border-top pt-2 mt-1">Argent en main</dt>
                    <dd class="col-5 border-top pt-2 mt-1 fw-bold"><x-money :montant="$caisse['en_main']" /></dd>
                    <dt class="col-7 fw-normal ps-4">dont à verser à la cimenterie<div class="small">Parts cimenterie encaissées, pas encore déposées</div></dt>
                    <dd class="col-5 text-danger"><x-money :montant="$caisse['a_verser']" /></dd>
                    <dt class="col-7 fw-normal ps-4">dont avances des clients<div class="small">Pas encore utilisées sur une commande</div></dt>
                    <dd class="col-5 text-info"><x-money :montant="$caisse['avances']" /></dd>
                    <dt class="col-7 ps-4">dont votre commission</dt>
                    <dd class="col-5 fw-bold {{ $caisse['commission'] < 0 ? 'text-danger' : 'text-warning' }}"><x-money :montant="$caisse['commission']" /></dd>
                </dl>
            </div>
            <div class="col-12 col-lg-6">
                <dl class="row money-summary mb-3">
                    <dt class="col-7">Reste dû à la cimenterie<div class="small fw-normal">Tous bordereaux, après BV et reports</div></dt>
                    <dd class="col-5 text-danger"><x-money :montant="$caisse['reste_du']" /></dd>
                    <dt class="col-7">Avoir chez la cimenterie<div class="small fw-normal">Versé en trop, paiera la prochaine livraison</div></dt>
                    <dd class="col-5 text-info"><x-money :montant="$caisse['avoir']" /></dd>
                </dl>
                <div class="alert alert-light border small mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Le paiement d'un client couvre d'abord la part cimenterie de sa commande, puis votre commission.
                    Pour garder votre commission, déposez seulement la part cimenterie ; si vous déposez tout,
                    l'excédent reste chez la cimenterie et paiera la livraison suivante.
                    @if($caisse['commission'] < 0)
                        <div class="text-danger mt-2">Commission négative : un paiement client ou un BV n'est sans doute pas encore saisi.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Commissions du mois --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Commission calculée" :valeur="format_fcfa($totaux['totale'])" icone="bi-calculator" couleur="warning"
                     :aide="format_nombre($totaux['sacs']).' sacs × commission par sac'" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Commission encaissée" :valeur="format_fcfa($totaux['encaissee'])" icone="bi-check2-circle" couleur="success" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Reste à encaisser" :valeur="format_fcfa($totaux['restante'])" icone="bi-hourglass-split" couleur="danger" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Pourcentage encaissé" :valeur="$totaux['pourcentage'].' %'" icone="bi-percent" couleur="info"
                     :progression="$totaux['pourcentage']" couleur-progression="success" />
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title-sm"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Commissions par commande</h2>
        <span class="badge text-bg-light">{{ $commandes->count() }}</span>
    </div>
    @if($commandes->isEmpty())
        <x-empty-state icone="bi-percent" titre="Aucune commission sur cette période" class="py-4">
            Les commandes enregistrées avec une commission par sac apparaîtront ici.
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards align-middle" data-table="commissions-commandes">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Commande</th>
                        <th scope="col" class="text-end" data-sort="1" data-sort-type="number">Sacs</th>
                        <th scope="col" class="text-end" data-sort="2" data-sort-type="number">Commission / sac</th>
                        <th scope="col" class="text-end" data-sort="3" data-sort-type="number">Commission calculée</th>
                        <th scope="col" class="text-end" data-sort="4" data-sort-type="number">Encaissée</th>
                        <th scope="col" class="text-end" data-sort="5" data-sort-type="number">Reste</th>
                        <th scope="col" data-sort="6" data-sort-type="number">Encaissement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($commandes as $commande)
                        @php $taux = \App\Http\Controllers\SuiviCommissionController::pourcentage($commande->commission_encaissee, $commande->commission_totale); @endphp
                        <tr data-row>
                            <td class="td-primary" data-sort-value="{{ $commande->client->nom }}">
                                <div>
                                    <a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->client->nom }}</a>
                                    <div class="small text-secondary">n° {{ $commande->id }} · semi {{ $commande->semi->numero }}</div>
                                </div>
                            </td>
                            <td data-label="Sacs" class="text-end" data-sort-value="{{ $commande->quantite_totale }}">{{ format_nombre($commande->quantite_totale) }}</td>
                            <td data-label="Commission / sac" class="text-end" data-sort-value="{{ $commande->prix_commission }}"><x-money :montant="$commande->prix_commission" /></td>
                            <td data-label="Calculée" class="text-end fw-semibold" data-sort-value="{{ $commande->commission_totale }}"><x-money :montant="$commande->commission_totale" /></td>
                            <td data-label="Encaissée" class="text-end text-success" data-sort-value="{{ $commande->commission_encaissee }}"><x-money :montant="$commande->commission_encaissee" /></td>
                            <td data-label="Reste" class="text-end {{ $commande->reste_commission > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}" data-sort-value="{{ $commande->reste_commission }}"><x-money :montant="$commande->reste_commission" /></td>
                            <td data-label="Encaissement" data-sort-value="{{ $taux }}">
                                <div class="d-flex align-items-center gap-2" style="min-width:120px">
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Commission encaissée" aria-valuenow="{{ $taux }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar {{ $taux >= 100 ? 'bg-success' : 'bg-warning' }}" style="width: {{ $taux }}%"></div>
                                    </div>
                                    <span class="small text-secondary tabular-nums">{{ $taux }} %</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Total</th>
                        <td class="text-end fw-semibold">{{ format_nombre($totaux['sacs']) }}</td>
                        <td></td>
                        <td class="text-end fw-bold"><x-money :montant="$totaux['totale']" /></td>
                        <td class="text-end fw-bold text-success"><x-money :montant="$totaux['encaissee']" /></td>
                        <td class="text-end fw-bold text-danger"><x-money :montant="$totaux['restante']" /></td>
                        <td class="fw-semibold">{{ $totaux['pourcentage'] }} %</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

</div>

@endsection
