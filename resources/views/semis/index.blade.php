@extends('layouts.app')

@section('title', 'Semis & livraisons')

@section('content')

<x-page-header titre="Semis & livraisons" :sous-titre="$semis->count().' semi(s) sur la période'"
               :fil="['Tableau de bord' => route('dashboard'), 'Semis' => null]">
    <x-slot:actions>
        <a href="{{ route('semis.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouveau semi</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    @if($semis->isEmpty())
        <x-empty-state icone="bi-truck" titre="Aucun semi sur cette période">
            Un semi correspond à un camion livré. Ajoutez-le, puis enregistrez les commandes des clients servis.
            <x-slot:action>
                <a href="{{ route('semis.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ajouter un semi</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-toolbar">
            <div class="search-input">
                <label for="recherche-semis" class="visually-hidden">Rechercher</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="recherche-semis" class="form-control" placeholder="N° de bordereau ou client…" data-table-search="semis">
                </div>
            </div>
            <label for="filtre-livraison" class="visually-hidden">Livraison</label>
            <select id="filtre-livraison" class="form-select" data-table-filter="semis" data-filter-key="livraison">
                <option value="">Toutes livraisons</option>
                <option value="livree">Livrés</option>
                <option value="a_venir">À venir</option>
                <option value="sans_date">Sans date</option>
            </select>
            <div class="ms-auto small text-secondary"><span data-table-count="semis">{{ $semis->count() }}</span> résultat(s)</div>
        </div>

        <div class="table-responsive">
            <table class="table table-app table-hover table-cards" data-table="semis">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Semi</th>
                        <th scope="col" data-sort="1">Livraison</th>
                        <th scope="col" class="text-end" data-sort="2" data-sort-type="number">Clients</th>
                        <th scope="col" data-sort="3" data-sort-type="number">Commandé / chargé</th>
                        <th scope="col" class="text-end" data-sort="4" data-sort-type="number">Chiffre d'affaires</th>
                        <th scope="col" class="text-end" data-sort="5" data-sort-type="number">Reste à payer</th>
                        <th scope="col" data-sort="6" data-sort-type="number">Cimenterie</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($semis as $semi)
                        @php
                            $clients = $semi->commandes->pluck('client_id')->unique()->count();
                            $sacs = $semi->commandes->sum(fn ($c) => $c->quantite_totale);
                            $ca = $semi->commandes->sum('montant_total');
                            $reste = $semi->commandes->sum(fn ($c) => $c->reste_a_payer);
                            $situation = $compte->get($semi->id);
                        @endphp
                        <tr data-row data-search="{{ $semi->numero }} {{ $semi->client?->nom }}" data-livraison="{{ $semi->statut_livraison }}">
                            <td class="td-primary" data-sort-value="{{ $semi->numero }}">
                                <div>
                                    <a href="{{ route('semis.show', $semi) }}" class="fw-semibold">{{ $semi->numero }}</a>
                                    <div class="small text-secondary">{{ $semi->client?->nom ?? "Client à compléter" }}</div>
                                </div>
                            </td>
                            <td data-label="Livraison" data-sort-value="{{ $semi->date_livraison?->format('Y-m-d') ?? '9999' }}">
                                <div class="d-flex flex-column align-items-end align-items-md-start gap-1">
                                    <x-livraison-badge :semi="$semi" />
                                    @if($semi->date_livraison)
                                        <span class="small text-secondary">{{ $semi->date_livraison->format('d/m/Y') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Clients" class="text-end" data-sort-value="{{ $clients }}">{{ $clients }}</td>
                            <td data-label="Sacs" data-sort-value="{{ $sacs }}"><x-chargement-semi :semi="$semi" /></td>
                            <td data-label="CA" class="text-end" data-sort-value="{{ $ca }}"><x-money :montant="$ca" /></td>
                            <td data-label="Reste" class="text-end {{ $reste > 0 ? 'text-danger fw-semibold' : 'text-secondary' }}" data-sort-value="{{ $reste }}"><x-money :montant="$reste" /></td>
                            <td data-label="Cimenterie" data-sort-value="{{ $situation['reste'] ?? 0 }}">
                                <div class="d-flex flex-column align-items-end align-items-md-start gap-1">
                                    <x-statut-cimenterie :statut="$situation['statut'] ?? 'a_completer'" />
                                    @if(($situation['reste'] ?? 0) > 0)
                                        <span class="small text-secondary">Reste <x-money :montant="$situation['reste']" /></span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('commandes.create', ['semi' => $semi->id]) }}" class="btn btn-sm btn-light btn-icon" aria-label="Ajouter une commande sur ce semi" title="Ajouter une commande">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('semis.show', $semi) }}" class="btn btn-sm btn-light btn-icon" aria-label="Voir le semi" title="Voir">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('semis.edit', $semi) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le semi" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    @if($semi->commandes->isEmpty())
                                        <x-delete-button :action="route('semis.destroy', $semi)" titre="Supprimer ce semi ?"
                                                         :message="'Le semi '.$semi->numero.' sera supprimé.'" />
                                    @else
                                        <button type="button" class="btn btn-sm btn-light btn-icon text-secondary" disabled
                                                aria-label="Suppression impossible : le semi contient des commandes" title="Contient des commandes : suppression impossible">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty="semis" hidden>
                        <td colspan="8"><x-empty-state icone="bi-search" titre="Aucun résultat" class="py-4" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
