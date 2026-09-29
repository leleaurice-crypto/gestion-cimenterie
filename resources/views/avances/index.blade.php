@extends('layouts.app')

@section('title', 'Avances clients')

@section('content')

<x-page-header titre="Avances clients"
               sous-titre="Sommes versées par les clients avant leurs commandes. Elles sont prélevées automatiquement sur leurs nouvelles commandes."
               :fil="['Avances' => null]">
    <x-slot:actions>
        <a href="{{ route('clients.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle avance (choisir un client)</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <x-stat-card libelle="Avances disponibles" :valeur="format_fcfa($totaux['disponible'])" icone="bi-piggy-bank" couleur="teal"
                     aide="Encore à prélever sur des commandes" />
    </div>
    <div class="col-6 col-md-4">
        <x-stat-card libelle="Total reçu" :valeur="format_fcfa($totaux['recu'])" icone="bi-cash-stack" couleur="success" />
    </div>
    <div class="col-6 col-md-4">
        <x-stat-card libelle="Déjà utilisé" :valeur="format_fcfa($totaux['utilise'])" icone="bi-arrow-left-right" couleur="primary" />
    </div>
</div>

<div class="card">
    <div class="table-toolbar">
        <div class="btn-group" role="group" aria-label="Filtre">
            <a href="{{ route('avances.index', ['filtre' => 'disponibles']) }}" class="btn btn-sm {{ $filtre === 'disponibles' ? 'btn-primary' : 'btn-light' }}">Avec solde disponible</a>
            <a href="{{ route('avances.index', ['filtre' => 'toutes']) }}" class="btn btn-sm {{ $filtre !== 'disponibles' ? 'btn-primary' : 'btn-light' }}">Toutes</a>
        </div>
        @if($avances->isNotEmpty())
            <div class="search-input ms-md-2">
                <label for="recherche-avances" class="visually-hidden">Rechercher</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="recherche-avances" class="form-control" placeholder="Client, observation…" data-table-search="avances">
                </div>
            </div>
        @endif
    </div>

    @if($avances->isEmpty())
        <x-empty-state icone="bi-piggy-bank" titre="{{ $filtre === 'disponibles' ? 'Aucune avance disponible' : 'Aucune avance enregistrée' }}">
            Pour enregistrer une avance, ouvrez la fiche du client puis cliquez sur « Enregistrer une avance ».
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards" data-table="avances">
                <thead>
                    <tr>
                        <th scope="col" data-sort="0">Client</th>
                        <th scope="col" data-sort="1">Date</th>
                        <th scope="col" class="text-end" data-sort="2" data-sort-type="number">Versé</th>
                        <th scope="col" class="text-end" data-sort="3" data-sort-type="number">Utilisé</th>
                        <th scope="col" class="text-end" data-sort="4" data-sort-type="number">Disponible</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($avances as $avance)
                        <tr data-row data-search="{{ $avance->client->nom }} {{ $avance->client->telephone }} {{ $avance->observation }}">
                            <td class="td-primary" data-sort-value="{{ $avance->client->nom }}">
                                <div>
                                    <a href="{{ route('clients.show', $avance->client) }}" class="fw-semibold">{{ $avance->client->nom }}</a>
                                    @if($avance->observation)
                                        <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($avance->observation, 40) }}</div>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Date" data-sort-value="{{ $avance->date_avance->format('Y-m-d') }}">{{ $avance->date_avance->format('d/m/Y') }}</td>
                            <td data-label="Versé" class="text-end" data-sort-value="{{ $avance->montant }}"><x-money :montant="$avance->montant" /></td>
                            <td data-label="Utilisé" class="text-end text-secondary" data-sort-value="{{ $avance->montant_utilise }}"><x-money :montant="$avance->montant_utilise" /></td>
                            <td data-label="Disponible" class="text-end fw-semibold {{ $avance->solde > 0 ? 'text-teal' : 'text-secondary' }}" data-sort-value="{{ $avance->solde }}"><x-money :montant="$avance->solde" /></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('avances.edit', $avance) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier l'avance" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    @if($avance->paiements->isEmpty())
                                        <x-delete-button :action="route('avances.destroy', $avance)" titre="Supprimer cette avance ?"
                                                         :message="'L\'avance de '.format_fcfa($avance->montant).' de '.$avance->client->nom.' sera supprimée.'" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty="avances" hidden>
                        <td colspan="6"><x-empty-state icone="bi-search" titre="Aucun résultat" class="py-4" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
