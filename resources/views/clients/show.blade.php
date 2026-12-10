@extends('layouts.app')

@section('title', $client->nom)

@section('content')

<x-page-header :titre="$client->nom" :fil="['Clients' => route('clients.index'), $client->nom => null]">
    <x-slot:actions>
        <a href="{{ route('clients.edit', $client) }}" class="btn btn-light"><i class="bi bi-pencil me-1" aria-hidden="true"></i> Modifier</a>
        <a href="{{ route('avances.create', $client) }}" class="btn btn-teal"><i class="bi bi-piggy-bank me-1" aria-hidden="true"></i> Enregistrer une avance</a>
        @if(session('periode_id'))
            <a href="{{ route('commandes.create', ['client' => $client->id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle commande</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-12 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-secondary mb-1">Coordonnées</div>
                <div class="mb-2"><i class="bi bi-telephone me-2 text-secondary" aria-hidden="true"></i><a href="tel:{{ $client->telephone }}">{{ $client->telephone }}</a></div>
                <div><i class="bi bi-geo-alt me-2 text-secondary" aria-hidden="true"></i>{{ $client->quartier }}</div>
                <div class="small text-secondary mt-3 mb-1">Prix de vente</div>
                <div class="d-flex flex-wrap gap-3">
                    <span><span class="badge-ciment ciment-32">32.5</span> {{ $client->prix32 !== null ? format_fcfa($client->prix32) : '—' }}</span>
                    <span><span class="badge-ciment ciment-42">42.5</span> {{ $client->prix42 !== null ? format_fcfa($client->prix42) : '—' }}</span>
                </div>
                <div class="small text-secondary mt-3">Client depuis le {{ $client->created_at?->format('d/m/Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Commandes" :valeur="$totaux['commandes']" icone="bi-receipt" couleur="primary" aide="Toutes périodes" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Total acheté" :valeur="format_fcfa($totaux['montant'])" icone="bi-graph-up-arrow" couleur="success"
                     :aide="'Payé : '.format_fcfa($totaux['paye'])" />
    </div>
    <div class="col-12 col-xl-3">
        <x-stat-card libelle="Solde dû" :valeur="format_fcfa($totaux['reste'])" icone="bi-hourglass-split" :couleur="$totaux['reste'] > 0 ? 'danger' : 'success'"
                     :aide="($totaux['reste'] > 0 ? 'À recouvrer' : 'Client à jour').($totaux['avance_disponible'] > 0 ? ' · Avance dispo : '.format_fcfa($totaux['avance_disponible']) : '')" />
    </div>
</div>

{{-- Avances de paiement --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="card-title-sm"><i class="bi bi-piggy-bank text-teal" aria-hidden="true"></i> Avances</h2>
        <span class="small">
            Disponible :
            <x-money :montant="$totaux['avance_disponible']" class="fw-bold {{ $totaux['avance_disponible'] > 0 ? 'text-teal' : 'text-secondary' }}" />
        </span>
    </div>
    @if($avances->isEmpty())
        <x-empty-state icone="bi-piggy-bank" titre="Aucune avance" class="py-4">
            Si le client verse de l'argent avant sa commande, enregistrez une avance : elle sera prélevée automatiquement sur ses prochaines commandes.
            <x-slot:action>
                <a href="{{ route('avances.create', $client) }}" class="btn btn-teal btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Enregistrer une avance</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-cards">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col" class="text-end">Versé</th>
                        <th scope="col" class="text-end">Utilisé</th>
                        <th scope="col" class="text-end">Disponible</th>
                        <th scope="col">Utilisation</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($avances as $avance)
                        <tr>
                            <td class="td-primary">
                                <div>
                                    <span class="fw-semibold">{{ $avance->date_avance->format('d/m/Y') }}</span>
                                    @if($avance->observation)
                                        <div class="small text-secondary">{{ $avance->observation }}</div>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Versé" class="text-end"><x-money :montant="$avance->montant" /></td>
                            <td data-label="Utilisé" class="text-end text-secondary"><x-money :montant="$avance->montant_utilise" /></td>
                            <td data-label="Disponible" class="text-end fw-semibold {{ $avance->solde > 0 ? 'text-teal' : 'text-secondary' }}"><x-money :montant="$avance->solde" /></td>
                            <td data-label="Utilisation" class="small">
                                @forelse($avance->paiements as $paiement)
                                    <div>
                                        <a href="{{ route('commandes.show', $paiement->commande_id) }}">Commande n° {{ $paiement->commande_id }}</a>
                                        <span class="text-secondary">({{ $paiement->commande->semi->periode->libelle }}) :</span>
                                        <x-money :montant="$paiement->montant_paye" />
                                    </div>
                                @empty
                                    <span class="text-secondary">Pas encore utilisée</span>
                                @endforelse
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('avances.edit', $avance) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier l'avance" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    @if($avance->paiements->isEmpty())
                                        <x-delete-button :action="route('avances.destroy', $avance)" titre="Supprimer cette avance ?"
                                                         :message="'L\'avance de '.format_fcfa($avance->montant).' du '.$avance->date_avance->format('d/m/Y').' sera supprimée.'" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-clock-history" aria-hidden="true"></i> Historique des commandes</h2></div>
    @if($commandes->isEmpty())
        <x-empty-state icone="bi-receipt" titre="Aucune commande pour ce client" />
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards">
                <thead>
                    <tr>
                        <th scope="col">Période</th>
                        <th scope="col">Semi</th>
                        <th scope="col">Ciment</th>
                        <th scope="col" class="text-end">Montant</th>
                        <th scope="col" class="text-end">Reste</th>
                        <th scope="col">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($commandes as $commande)
                        <tr>
                            <td class="td-primary">
                                <a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->semi->periode->libelle }}</a>
                                <span class="small text-secondary ms-1">n° {{ $commande->id }}</span>
                            </td>
                            <td data-label="Semi">{{ $commande->semi->numero }}</td>
                            <td data-label="Ciment"><x-ciment-badges :commande="$commande" /></td>
                            <td data-label="Montant" class="text-end"><x-money :montant="$commande->montant_total" /></td>
                            <td data-label="Reste" class="text-end {{ $commande->reste_a_payer > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}"><x-money :montant="$commande->reste_a_payer" /></td>
                            <td data-label="Statut"><x-statut-badge :statut="$commande->statut" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
