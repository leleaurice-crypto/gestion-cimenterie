@extends('layouts.app')

@section('title', 'Clients')

@section('content')

<x-page-header titre="Clients" :sous-titre="$clients->total().' client(s) · commun à toutes les périodes'"
               :fil="['Clients' => null]">
    <x-slot:actions>
        <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Nouveau client</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" action="{{ route('clients.index') }}" class="table-toolbar" role="search">
        <div class="search-input">
            <label for="q" class="visually-hidden">Rechercher un client</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="q" name="q" value="{{ $recherche }}" class="form-control" placeholder="Nom, téléphone, quartier…">
            </div>
        </div>
        <button class="btn btn-light" data-no-loading>Rechercher</button>
        @if($recherche !== '')
            <a href="{{ route('clients.index') }}" class="btn btn-link">Effacer</a>
        @endif
    </form>

    @if($clients->isEmpty())
        @if($recherche !== '')
            <x-empty-state icone="bi-search" titre="Aucun client trouvé">Aucun client ne correspond à « {{ $recherche }} ».</x-empty-state>
        @else
            <x-empty-state icone="bi-people" titre="Aucun client enregistré">
                Ajoutez vos clients pour pouvoir leur associer des commandes.
                <x-slot:action>
                    <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Ajouter un client</a>
                </x-slot:action>
            </x-empty-state>
        @endif
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Téléphone</th>
                        <th scope="col">Quartier</th>
                        <th scope="col" class="text-end">Commandes</th>
                        <th scope="col" class="text-end">Avance dispo.</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clients as $client)
                        <tr>
                            <td class="td-primary"><a href="{{ route('clients.show', $client) }}" class="fw-semibold">{{ $client->nom }}</a></td>
                            <td data-label="Téléphone"><a href="tel:{{ $client->telephone }}" class="text-body">{{ $client->telephone }}</a></td>
                            <td data-label="Quartier">{{ $client->quartier }}</td>
                            <td data-label="Commandes" class="text-end">{{ $client->commandes_count }}</td>
                            @php $avanceDispo = $client->avances->sum(fn ($a) => $a->solde); @endphp
                            <td data-label="Avance dispo." class="text-end {{ $avanceDispo > 0 ? 'text-teal fw-semibold' : 'text-secondary' }}">
                                {{ $avanceDispo > 0 ? format_fcfa($avanceDispo) : '—' }}
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('clients.show', $client) }}" class="btn btn-sm btn-light btn-icon" aria-label="Voir la fiche de {{ $client->nom }}" title="Fiche client">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('avances.create', $client) }}" class="btn btn-sm btn-light btn-icon text-teal" aria-label="Enregistrer une avance pour {{ $client->nom }}" title="Enregistrer une avance">
                                        <i class="bi bi-piggy-bank" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('clients.edit', $client) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier {{ $client->nom }}" title="Modifier">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    @if($client->commandes_count === 0 && $client->avances->isEmpty())
                                        <x-delete-button :action="route('clients.destroy', $client)" titre="Supprimer ce client ?"
                                                         :message="'Le client '.$client->nom.' sera définitivement supprimé.'" />
                                    @else
                                        <button type="button" class="btn btn-sm btn-light btn-icon text-secondary" disabled
                                                aria-label="Suppression impossible : le client a des commandes ou des avances" title="Ce client a des commandes ou des avances : suppression impossible">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($clients->hasPages())
            <div class="px-3 pt-3 border-top">
                {{ $clients->links() }}
            </div>
        @endif
    @endif
</div>

@endsection
