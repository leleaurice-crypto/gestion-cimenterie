@extends('layouts.app')

@section('title', 'Commandes')

@section('content')

<x-page-header titre="Commandes" :sous-titre="$totalCommandes.' commande(s) sur la période'"
               :fil="['Tableau de bord' => route('dashboard'), 'Commandes' => null]">
    <x-slot:actions>
        @if($totalCommandes > 0)
            <a href="{{ route('commandes.export') }}" class="btn btn-light">
                <i class="bi bi-download me-1" aria-hidden="true"></i> Exporter (Excel)
            </a>
        @endif
        <a href="{{ route('commandes.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle commande
        </a>
    </x-slot:actions>
</x-page-header>

@php $colStat = commissions_visibles() ? 'col-6 col-xl-3' : 'col-12 col-md-4'; @endphp
<div class="row g-3 mb-4">
    <div class="{{ $colStat }}">
        <x-stat-card libelle="Total ventes" :valeur="format_fcfa($totalVentes)" icone="bi-graph-up-arrow" couleur="primary" />
    </div>
    <div class="{{ $colStat }}">
        <x-stat-card libelle="Total encaissé" :valeur="format_fcfa($totalPaye)" icone="bi-cash-stack" couleur="success" />
    </div>
    <div class="{{ $colStat }}">
        <x-stat-card libelle="À récupérer" :valeur="format_fcfa($resteGlobal)" icone="bi-hourglass-split" couleur="danger" />
    </div>
    @commissions
    <div class="col-6 col-xl-3 no-print">
        <x-stat-card libelle="Commissions" :valeur="format_fcfa($totalCommission)" icone="bi-percent" couleur="warning"
                     :aide="'Encaissée : '.format_fcfa($commissionEncaissee).' · Reste : '.format_fcfa($resteCommission).' · Cimenterie : '.format_fcfa($partCimenterie)" />
    </div>
    @endcommissions
</div>

<div class="card">
    @if($commandes->isEmpty())
        <x-empty-state icone="bi-receipt" titre="Aucune commande sur cette période">
            Enregistrez la première commande d'un client servi par un semi.
            <x-slot:action>
                <a href="{{ route('commandes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle commande</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-toolbar">
            <div class="search-input">
                <label for="recherche-commandes" class="visually-hidden">Rechercher</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="recherche-commandes" class="form-control" placeholder="Client, téléphone, semi…" data-table-search="commandes">
                </div>
            </div>
            <label for="filtre-statut" class="visually-hidden">Statut</label>
            <select id="filtre-statut" class="form-select" data-table-filter="commandes" data-filter-key="statut">
                <option value="">Tous les statuts</option>
                <option value="non-soldee">Non soldées</option>
                <option value="payee">Payées</option>
                <option value="partielle">Partielles</option>
                <option value="impayee">Impayées</option>
            </select>
            <label for="filtre-semi" class="visually-hidden">Semi</label>
            <select id="filtre-semi" class="form-select" data-table-filter="commandes" data-filter-key="semi">
                <option value="">Tous les semis</option>
                @foreach($semis as $semi)
                    <option value="{{ $semi->id }}">{{ $semi->numero }}</option>
                @endforeach
            </select>
            <label for="filtre-ciment" class="visually-hidden">Type de ciment</label>
            <select id="filtre-ciment" class="form-select" data-table-filter="commandes" data-filter-key="ciment">
                <option value="">Tous ciments</option>
                <option value="32">CPJ 32.5</option>
                <option value="42">CPJ 42.5</option>
            </select>
            <div class="ms-auto small text-secondary"><span data-table-count="commandes">{{ $commandes->count() }}</span> résultat(s)</div>
        </div>

        <div class="table-responsive">
            <table class="table table-app table-hover table-cards" data-table="commandes">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Client</th>
                        <th scope="col" data-sort="1">Semi</th>
                        <th scope="col">Ciment</th>
                        <th scope="col" class="text-end" data-sort="3" data-sort-type="number">Montant</th>
                        <th scope="col" data-sort="4" data-sort-type="number">Paiement</th>
                        <th scope="col" class="text-end" data-sort="5" data-sort-type="number">Reste</th>
                        <th scope="col" data-sort="6">Statut</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($commandes as $commande)
                        <tr data-row
                            data-search="{{ $commande->client->nom }} {{ $commande->client->telephone }} {{ $commande->client->quartier }} {{ $commande->semi->numero }} {{ $commande->semi->client?->nom }}"
                            data-statut="{{ $commande->statut }}"
                            data-semi="{{ $commande->semi_id }}"
                            data-ciment="{{ trim(($commande->ciment32 ? '32 ' : '').($commande->ciment42 ? '42' : '')) }}">
                            <td class="td-primary" data-sort-value="{{ $commande->client->nom }}">
                                <a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->client->nom }}</a>
                                <div class="small text-secondary d-none d-md-block">{{ $commande->created_at?->format('d/m/Y') }}</div>
                            </td>
                            <td data-label="Semi">{{ $commande->semi->numero }}</td>
                            <td data-label="Ciment"><x-ciment-badges :commande="$commande" /></td>
                            <td data-label="Montant" class="text-end" data-sort-value="{{ $commande->montant_total }}"><x-money :montant="$commande->montant_total" /></td>
                            <td data-label="Payé" data-sort-value="{{ $commande->taux_paiement }}">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" role="progressbar" aria-label="Payé" aria-valuenow="{{ $commande->taux_paiement }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar bg-success" style="width: {{ $commande->taux_paiement }}%"></div>
                                    </div>
                                    <span class="small text-secondary tabular-nums">{{ $commande->taux_paiement }}%</span>
                                </div>
                            </td>
                            <td data-label="Reste" class="text-end {{ $commande->reste_a_payer > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}" data-sort-value="{{ $commande->reste_a_payer }}">
                                <x-money :montant="$commande->reste_a_payer" />
                            </td>
                            <td data-label="Statut" data-sort-value="{{ $commande->statut }}"><x-statut-badge :statut="$commande->statut" /></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    @if($commande->reste_a_payer > 0)
                                        <a href="{{ route('paiements.create', $commande) }}" class="btn btn-sm btn-success" title="Enregistrer un paiement">
                                            <i class="bi bi-cash-coin" aria-hidden="true"></i><span class="d-md-none d-xl-inline ms-1">Paiement</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('commandes.show', $commande) }}" class="btn btn-sm btn-light btn-icon" aria-label="Voir la commande" title="Voir">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('commandes.edit', $commande) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier la commande" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <x-delete-button :action="route('commandes.destroy', $commande)"
                                                     titre="Supprimer la commande ?"
                                                     :message="'La commande de '.$commande->client->nom.' ('.format_fcfa($commande->montant_total).') sera supprimée'.($commande->paiements->count() ? ' ainsi que ses '.$commande->paiements->count().' paiement(s)' : '').'. Cette action est irréversible.'" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty="commandes" hidden>
                        <td colspan="8">
                            <x-empty-state icone="bi-search" titre="Aucun résultat" class="py-4">Modifiez la recherche ou les filtres.</x-empty-state>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
