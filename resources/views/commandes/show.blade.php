@extends('layouts.app')

@section('title', 'Commande n° '.$commande->id)

@section('content')

@php
    // Commissions masquées : un prélèvement de commission sans versement n'est pas listé.
    $paiementsAffiches = commissions_affichees()
        ? $commande->paiements
        : $commande->paiements->filter(fn ($p) => (float) $p->montant_paye > 0);
@endphp

<x-page-header :titre="'Commande n° '.$commande->id"
               :sous-titre="'Enregistrée le '.$commande->created_at?->format('d/m/Y').' · '.$commande->semi->periode->libelle"
               :fil="['Commandes' => route('commandes.index'), 'Commande n° '.$commande->id => null]">
    <x-slot:actions>
        <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1" aria-hidden="true"></i> Imprimer</button>
        <a href="{{ route('commandes.edit', $commande) }}" class="btn btn-light"><i class="bi bi-pencil me-1" aria-hidden="true"></i> Modifier</a>
        @if($commande->reste_a_payer > 0)
            <a href="{{ route('paiements.create', $commande) }}" class="btn btn-success"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i> Enregistrer un paiement</a>
        @endif
    </x-slot:actions>
</x-page-header>

@if($commande->reste_a_payer > 0 && $soldeAvances > 0)
    <div class="alert alert-teal d-flex flex-wrap align-items-center gap-3 no-print">
        <i class="bi bi-piggy-bank fs-4" aria-hidden="true"></i>
        <div class="flex-grow-1">
            <strong>{{ $commande->client->nom }}</strong> dispose d'une avance de <strong>{{ format_fcfa($soldeAvances) }}</strong>.
            <div class="small">Le prélèvement réglera {{ format_fcfa(min($soldeAvances, $commande->reste_a_payer)) }} sur le reste à payer.</div>
        </div>
        <form method="POST" action="{{ route('avances.appliquer', $commande) }}">
            @csrf
            <button type="submit" class="btn btn-teal" data-loading-text="Prélèvement…">
                <i class="bi bi-arrow-down-circle me-1" aria-hidden="true"></i> Prélever sur l'avance
            </button>
        </form>
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-lg-8">

        {{-- Client & semi --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-sm-6">
                        <div class="small text-secondary mb-1"><i class="bi bi-person me-1" aria-hidden="true"></i>Client</div>
                        <a href="{{ route('clients.show', $commande->client) }}" class="fw-bold fs-5 d-block">{{ $commande->client->nom }}</a>
                        <div class="text-secondary small">
                            <i class="bi bi-telephone me-1" aria-hidden="true"></i><a href="tel:{{ $commande->client->telephone }}">{{ $commande->client->telephone }}</a>
                            <span class="mx-1">·</span>
                            <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $commande->client->quartier }}
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="small text-secondary mb-1"><i class="bi bi-truck me-1" aria-hidden="true"></i>Semi</div>
                        <a href="{{ route('semis.show', $commande->semi) }}" class="fw-bold fs-5 d-block">{{ $commande->semi->numero }}</a>
                        <div class="text-secondary small">
                            {{ $commande->semi->client?->nom }}
                            @if($commande->semi->date_livraison)
                                · livraison le {{ $commande->semi->date_livraison->format('d/m/Y') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Lignes de ciment --}}
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-box-seam" aria-hidden="true"></i> Ciment livré</h2></div>
            <div class="table-responsive">
                <table class="table table-app">
                    <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col" class="text-end">Quantité</th>
                            <th scope="col" class="text-end">Prix unitaire</th>
                            <th scope="col" class="text-end">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle)
                            @if($commande->{'ciment'.$type})
                                <tr>
                                    <td><span class="badge-ciment ciment-{{ $type }}">{{ $libelle }}</span></td>
                                    <td class="text-end">{{ format_nombre($commande->{'quantite'.$type}) }} sacs</td>
                                    <td class="text-end"><x-money :montant="$commande->{'prix'.$type}" /></td>
                                    <td class="text-end fw-semibold"><x-money :montant="$commande->{'quantite'.$type} * $commande->{'prix'.$type}" /></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">Total</th>
                            <td class="text-end fw-semibold">{{ format_nombre($commande->quantite_totale) }} sacs</td>
                            <td></td>
                            <td class="text-end fw-bold"><x-money :montant="$commande->montant_total" /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Historique des paiements --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-clock-history" aria-hidden="true"></i> Historique des paiements</h2>
                <span class="badge text-bg-light">{{ $paiementsAffiches->count() }}</span>
            </div>
            @if($paiementsAffiches->isEmpty())
                <x-empty-state icone="bi-cash-coin" titre="Aucun paiement enregistré" class="py-4">
                    Le client n'a encore rien versé pour cette commande.
                    @if($commande->reste_a_payer > 0)
                        <x-slot:action>
                            <a href="{{ route('paiements.create', $commande) }}" class="btn btn-success btn-sm no-print"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Enregistrer un paiement</a>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-app table-cards">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col" class="text-end">Montant payé</th>
                                @commissions<th scope="col" class="text-end no-print">Commission</th>@endcommissions
                                <th scope="col">N° du B.V</th>
                                <th scope="col">Observation</th>
                                <th scope="col" class="text-end no-print"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($paiementsAffiches as $paiement)
                                {{-- Un prélèvement de commission seul n'apparaît jamais sur le reçu imprimé --}}
                                <tr @class(['no-print' => (float) $paiement->montant_paye <= 0])>
                                    <td class="td-primary fw-semibold">{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                                    <td data-label="Montant payé" class="text-end text-success fw-semibold"><x-money :montant="$paiement->montant_paye" /></td>
                                    @commissions<td data-label="Commission" class="text-end no-print"><x-money :montant="$paiement->commission_prelevee" /></td>@endcommissions
                                    <td data-label="N° du B.V">{{ $paiement->numero_bv ?: '—' }}</td>
                                    <td data-label="Observation" class="text-secondary small">
                                        @if($paiement->avance_id)
                                            <span class="badge-statut statut-avance me-1"><i class="bi bi-piggy-bank" aria-hidden="true"></i>Avance</span>
                                        @endif
                                        {{ $paiement->observation ?: ($paiement->avance_id ? '' : '—') }}
                                    </td>
                                    <td class="text-end no-print">
                                        <div class="table-actions">
                                            <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le paiement" title="Modifier">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                            </a>
                                            <x-delete-button :action="route('paiements.destroy', $paiement)"
                                                             titre="Supprimer ce paiement ?"
                                                             :message="'Le paiement de '.format_fcfa($paiement->montant_paye).' du '.$paiement->date_paiement->format('d/m/Y').' sera supprimé et le reste à payer augmentera d\'autant.'" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Situation financière --}}
    <div class="col-12 col-lg-4">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-wallet2" aria-hidden="true"></i> Situation</h2>
                <x-statut-badge :statut="$commande->statut" />
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Payé</span><span class="fw-semibold">{{ $commande->taux_paiement }} %</span>
                </div>
                <div class="progress mb-3" style="height:8px" role="progressbar" aria-label="Pourcentage payé" aria-valuenow="{{ $commande->taux_paiement }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: {{ $commande->taux_paiement }}%"></div>
                </div>

                <dl class="row money-summary mb-0">
                    <dt class="col-7">Montant total</dt><dd class="col-5"><x-money :montant="$commande->montant_total" /></dd>
                    <dt class="col-7">Montant payé</dt><dd class="col-5 text-success"><x-money :montant="$commande->total_paye" /></dd>
                    <dt class="col-7">Reste à payer</dt><dd class="col-5 {{ $commande->reste_a_payer > 0 ? 'text-danger' : '' }}"><x-money :montant="$commande->reste_a_payer" /></dd>
                </dl>
            </div>
        </div>

        @commissions
        <div class="card no-print">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-percent" aria-hidden="true"></i> Commission</h2></div>
            <div class="card-body">
                <dl class="row money-summary mb-0">
                    @foreach(['32' => '32.5', '42' => '42.5'] as $type => $libelle)
                        @if($commande->{'ciment'.$type})
                            <dt class="col-7">Par sac {{ $libelle }}
                                @if($commande->{'prix_cimenterie'.$type} !== null)
                                    <div class="small fw-normal">{{ format_nombre($commande->{'prix'.$type}) }} − {{ format_nombre($commande->{'prix_cimenterie'.$type}) }} (cimenterie)</div>
                                @endif
                            </dt>
                            <dd class="col-5"><x-money :montant="$commande->commissionParSac($type)" /></dd>
                        @endif
                    @endforeach
                    <dt class="col-7">Commission totale</dt><dd class="col-5"><x-money :montant="$commande->commission_totale" /></dd>
                    <dt class="col-7">Déjà prélevée</dt><dd class="col-5"><x-money :montant="$commande->commission_prelevee" /></dd>
                    <dt class="col-7">Restante</dt><dd class="col-5 text-warning"><x-money :montant="$commande->reste_commission" /></dd>
                    <dt class="col-7 border-top pt-2 mt-1">Montant banque<div class="small fw-normal">Total − commission</div></dt><dd class="col-5 border-top pt-2 mt-1"><x-money :montant="$commande->montant_banque" /></dd>
                </dl>
            </div>
        </div>
        @endcommissions

        <div class="mt-4 no-print">
            <x-delete-button :action="route('commandes.destroy', $commande)" libelle="Supprimer la commande" class="btn btn-outline-danger w-100"
                             titre="Supprimer la commande ?"
                             :message="'Cette commande'.($commande->paiements->count() ? ' et ses '.$commande->paiements->count().' paiement(s)' : '').' seront définitivement supprimés.'" />
        </div>
    </div>
</div>

@endsection
