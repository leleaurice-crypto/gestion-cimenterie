@extends('layouts.app')

@section('title', 'Privés')

@section('content')

<x-page-header titre="Privés" :sous-titre="'Suivi des commissions · '.request()->attributes->get('periodeCourante')->libelle"
               :fil="['Tableau de bord' => route('dashboard'), 'Privés' => null]" />

<div class="no-print">

{{-- Synthèse --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Commission calculée" :valeur="format_fcfa($totaux['totale'])" icone="bi-calculator" couleur="warning"
                     :aide="format_nombre($totaux['sacs']).' sacs × commission par sac'" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Commission prélevée" :valeur="format_fcfa($totaux['prelevee'])" icone="bi-check2-circle" couleur="success" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Reste à prélever" :valeur="format_fcfa($totaux['restante'])" icone="bi-hourglass-split" couleur="danger"
                     :aide="$totaux['a_valider'].' paiement(s) à valider'" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Pourcentage prélevé" :valeur="$totaux['pourcentage'].' %'" icone="bi-percent" couleur="info"
                     :progression="$totaux['pourcentage']" couleur-progression="success" />
    </div>
</div>

{{-- Détail par commande --}}
<div class="card mb-4">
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
                        <th scope="col" class="text-end" data-sort="4" data-sort-type="number">Prélevée</th>
                        <th scope="col" class="text-end" data-sort="5" data-sort-type="number">Reste</th>
                        <th scope="col" data-sort="6" data-sort-type="number">Prélèvement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($commandes as $commande)
                        @php $taux = \App\Http\Controllers\SuiviCommissionController::pourcentage($commande->commission_prelevee, $commande->commission_totale); @endphp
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
                            <td data-label="Prélevée" class="text-end text-success" data-sort-value="{{ $commande->commission_prelevee }}"><x-money :montant="$commande->commission_prelevee" /></td>
                            <td data-label="Reste" class="text-end {{ $commande->reste_commission > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}" data-sort-value="{{ $commande->reste_commission }}"><x-money :montant="$commande->reste_commission" /></td>
                            <td data-label="Prélèvement" data-sort-value="{{ $taux }}">
                                <div class="d-flex align-items-center gap-2" style="min-width:120px">
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Commission prélevée" aria-valuenow="{{ $taux }}" aria-valuemin="0" aria-valuemax="100">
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
                        <td class="text-end fw-bold text-success"><x-money :montant="$totaux['prelevee']" /></td>
                        <td class="text-end fw-bold text-danger"><x-money :montant="$totaux['restante']" /></td>
                        <td class="fw-semibold">{{ $totaux['pourcentage'] }} %</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

{{-- Paiements : validation du prélèvement --}}
<div class="card">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-cash-coin text-success" aria-hidden="true"></i> Derniers paiements enregistrés</h2></div>
    <div class="table-toolbar">
        <div class="btn-group" role="group" aria-label="Filtre">
            @foreach(['toutes' => 'Tous les paiements', 'a-valider' => 'À valider', 'prelevees' => 'Prélevées'] as $cle => $libelle)
                <a href="{{ route('commissions.index', ['filtre' => $cle]) }}" class="btn btn-sm {{ $filtre === $cle ? 'btn-primary' : 'btn-light' }}"
                   @if($filtre === $cle) aria-current="page" @endif>{{ $libelle }}</a>
            @endforeach
        </div>
        @if($paiements->isNotEmpty())
            <div class="search-input ms-md-2">
                <label for="recherche-commissions" class="visually-hidden">Rechercher</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="recherche-commissions" class="form-control" placeholder="Client, semi…" data-table-search="commissions">
                </div>
            </div>
        @endif
    </div>

    @if($paiements->isEmpty())
        <x-empty-state icone="bi-cash-coin" titre="{{ $filtre === 'a-valider' ? 'Aucune commission à valider' : 'Aucun paiement' }}">
            {{ $filtre === 'a-valider' ? 'Toutes les commissions des paiements de la période sont prélevées.' : 'Aucun paiement enregistré sur cette période.' }}
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards align-middle" data-table="commissions">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Date</th>
                        <th scope="col" data-sort="1">Client</th>
                        <th scope="col" class="text-end" data-sort="2" data-sort-type="number">Paiement</th>
                        <th scope="col">Commission</th>
                        <th scope="col" class="text-end">Prélèvement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paiements as $paiement)
                        @php
                            $commande = $paiement->commande;
                            $prelevee = (float) $paiement->commission_prelevee > 0;
                            $sansCommission = ! $prelevee && $paiement->commission_suggeree <= 0;
                            $erreur = old('paiement_id') == $paiement->id ? $errors->first('commission_prelevee') : null;
                        @endphp
                        <tr data-row data-search="{{ $commande->client->nom }} {{ $commande->semi->numero }} {{ $paiement->observation }}">
                            <td class="td-primary fw-semibold" data-sort-value="{{ $paiement->date_paiement->format('Y-m-d') }}">{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                            <td data-label="Client" data-sort-value="{{ $commande->client->nom }}">
                                <a href="{{ route('commandes.show', $commande) }}">{{ $commande->client->nom }}</a>
                                <div class="small text-secondary">n° {{ $commande->id }} · semi {{ $commande->semi->numero }}</div>
                            </td>
                            <td data-label="Paiement" class="text-end fw-semibold text-success" data-sort-value="{{ $paiement->montant_paye }}">
                                <x-money :montant="$paiement->montant_paye" />
                                @if($paiement->avance_id)
                                    <div><span class="badge-statut statut-avance"><i class="bi bi-piggy-bank" aria-hidden="true"></i>Avance</span></div>
                                @endif
                            </td>
                            <td data-label="Commission">
                                @if($prelevee)
                                    <span class="badge-statut statut-payee"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Prélevée</span>
                                    <span class="fw-semibold ms-1"><x-money :montant="$paiement->commission_prelevee" /></span>
                                @elseif($sansCommission)
                                    <span class="text-secondary small">Rien à prélever</span>
                                @else
                                    <span class="badge-statut statut-impayee"><i class="bi bi-x-circle-fill" aria-hidden="true"></i>Non prélevée</span>
                                    <div class="small text-secondary mt-1">Part proposée : {{ format_fcfa($paiement->commission_suggeree) }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($prelevee)
                                    <form method="POST" action="{{ route('commissions.annuler', $paiement) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                data-confirm="La commission de {{ format_fcfa($paiement->commission_prelevee) }} sera de nouveau à prélever."
                                                data-confirm-title="Annuler le prélèvement ?" data-confirm-button="Annuler le prélèvement">
                                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i> Annuler
                                        </button>
                                    </form>
                                @elseif(! $sansCommission)
                                    <div class="d-flex flex-column align-items-end gap-2">
                                        {{-- 1. Valider la part proposée --}}
                                        <form method="POST" action="{{ route('commissions.valider', $paiement) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="valider_proposition" value="1">
                                            <input type="hidden" name="paiement_id" value="{{ $paiement->id }}">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i> Valider {{ format_fcfa($paiement->commission_suggeree) }}
                                            </button>
                                        </form>

                                        {{-- 2. Ou saisir soi-même le montant prélevé --}}
                                        <form method="POST" action="{{ route('commissions.valider', $paiement) }}" class="d-flex gap-1 align-items-start" novalidate>
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="paiement_id" value="{{ $paiement->id }}">
                                            <div>
                                                <label for="commission-{{ $paiement->id }}" class="visually-hidden">Autre montant prélevé</label>
                                                <div class="input-group input-group-sm {{ $erreur ? 'has-validation' : '' }}" style="width: 170px">
                                                    <input type="number" id="commission-{{ $paiement->id }}" name="commission_prelevee" min="0" step="any" inputmode="decimal"
                                                           value="{{ old('paiement_id') == $paiement->id ? old('commission_prelevee') : '' }}" placeholder="Autre montant"
                                                           class="form-control text-end {{ $erreur ? 'is-invalid' : '' }}">
                                                    <span class="input-group-text">FCFA</span>
                                                    @if($erreur)
                                                        <div class="invalid-feedback text-start">{{ $erreur }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-success">Enregistrer</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty="commissions" hidden>
                        <td colspan="5"><x-empty-state icone="bi-search" titre="Aucun résultat" class="py-4" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

</div>

@endsection
