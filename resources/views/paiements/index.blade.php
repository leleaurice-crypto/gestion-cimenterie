@extends('layouts.app')

@section('title', 'Paiements')

@section('content')

<x-page-header titre="Paiements" :sous-titre="$totaux['nombre'].' paiement(s) sur la période'"
               :fil="['Tableau de bord' => route('dashboard'), 'Paiements' => null]" />

<div class="row g-3 mb-4">
    <div class="col-12 {{ commissions_affichees() ? 'col-md-4' : '' }}">
        <x-stat-card libelle="Total encaissé" :valeur="format_fcfa($totaux['montant'])" icone="bi-cash-stack" couleur="success" />
    </div>
    @commissions
    <div class="col-6 col-md-4 no-print">
        <x-stat-card libelle="Commissions prélevées" :valeur="format_fcfa($totaux['commission'])" icone="bi-percent" couleur="warning" />
    </div>
    <div class="col-6 col-md-4 no-print">
        <x-stat-card libelle="Encaissé net" :valeur="format_fcfa($totaux['net'])" icone="bi-wallet2" couleur="info"
                     aide="Encaissé − commissions prélevées" />
    </div>
    @endcommissions
</div>

<div class="card">
    @if($paiements->isEmpty())
        <x-empty-state icone="bi-cash-coin" titre="Aucun paiement sur cette période">
            Les paiements s'enregistrent depuis la fiche d'une commande.
            <x-slot:action>
                <a href="{{ route('commandes.index', ['statut' => 'non-soldee']) }}" class="btn btn-primary">Voir les commandes non soldées</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-toolbar">
            <div class="search-input">
                <label for="recherche-paiements" class="visually-hidden">Rechercher</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="recherche-paiements" class="form-control" placeholder="Client, semi, observation…" data-table-search="paiements">
                </div>
            </div>
            <div class="ms-auto small text-secondary"><span data-table-count="paiements">{{ $paiements->count() }}</span> résultat(s)</div>
        </div>

        <div class="table-responsive">
            <table class="table table-app table-hover table-cards" data-table="paiements">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Date</th>
                        <th scope="col" data-sort="1">Client</th>
                        <th scope="col">Commande</th>
                        <th scope="col" class="text-end" data-sort="3" data-sort-type="number">Montant</th>
                        @commissions<th scope="col" class="text-end no-print" data-sort="4" data-sort-type="number">Commission</th>@endcommissions
                        <th scope="col">N° du B.V</th>
                        <th scope="col">Observation</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paiements as $paiement)
                        <tr data-row @class(['no-print' => (float) $paiement->montant_paye <= 0]) data-search="{{ $paiement->commande->client->nom }} {{ $paiement->commande->semi->numero }} {{ $paiement->numero_bv }} {{ $paiement->observation }}">
                            <td class="td-primary fw-semibold" data-sort-value="{{ $paiement->date_paiement->format('Y-m-d') }}">{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                            <td data-label="Client"><a href="{{ route('clients.show', $paiement->commande->client) }}">{{ $paiement->commande->client->nom }}</a></td>
                            <td data-label="Commande"><a href="{{ route('commandes.show', $paiement->commande_id) }}">n° {{ $paiement->commande_id }}</a> <span class="text-secondary small">· {{ $paiement->commande->semi->numero }}</span></td>
                            <td data-label="Montant" class="text-end text-success fw-semibold" data-sort-value="{{ $paiement->montant_paye }}"><x-money :montant="$paiement->montant_paye" /></td>
                            @commissions<td data-label="Commission" class="text-end no-print" data-sort-value="{{ $paiement->commission_prelevee }}"><x-money :montant="$paiement->commission_prelevee" /></td>@endcommissions
                            <td data-label="N° du B.V">{{ $paiement->numero_bv ?: '—' }}</td>
                            <td data-label="Observation" class="small text-secondary">
                                @if($paiement->avance_id)
                                    <span class="badge-statut statut-avance me-1"><i class="bi bi-piggy-bank" aria-hidden="true"></i>Avance</span>
                                @else
                                    {{ \Illuminate\Support\Str::limit($paiement->observation, 50) ?: '—' }}
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le paiement" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <x-delete-button :action="route('paiements.destroy', $paiement)" titre="Supprimer ce paiement ?"
                                                     :message="'Le paiement de '.format_fcfa($paiement->montant_paye).' de '.$paiement->commande->client->nom.' sera supprimé.'" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty="paiements" hidden>
                        <td colspan="8"><x-empty-state icone="bi-search" titre="Aucun résultat" class="py-4" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
