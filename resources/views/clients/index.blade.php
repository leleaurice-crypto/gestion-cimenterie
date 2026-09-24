@extends('layouts.app')

@section('titre', 'Clients')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Clients</h1>
        <p class="text-muted mb-0">Communs à toutes les périodes · la dette couvre tous les mois.</p>
    </div>
    <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nouveau client</a>
</div>

<form method="GET" class="mb-3" role="search">
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="search" name="q" value="{{ $recherche }}" class="form-control" placeholder="Rechercher par nom, téléphone ou quartier">
        @if($recherche)
            <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">Effacer</a>
        @endif
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nom</th>
                    <th>Téléphone</th>
                    <th>Quartier</th>
                    <th class="text-center">Commandes</th>
                    <th class="montant">Doit encore</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    @php $dette = $client->commandes->sum('reste_a_payer'); @endphp
                    <tr>
                        <td><a href="{{ route('clients.show', $client) }}" class="fw-semibold">{{ $client->nom }}</a></td>
                        <td><a href="tel:{{ $client->telephone }}" class="text-decoration-none">{{ $client->telephone }}</a></td>
                        <td>{{ $client->quartier }}</td>
                        <td class="text-center">{{ $client->commandes->count() }}</td>
                        <td class="montant {{ $dette > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">@fcfa($dette)</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('clients.edit', $client) }}" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                            @if($client->commandes->isEmpty())
                                <form method="POST" action="{{ route('clients.destroy', $client) }}" class="d-inline"
                                      onsubmit="return confirm('Supprimer le client {{ $client->nom }} ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            {{ $recherche ? 'Aucun client ne correspond à la recherche.' : 'Aucun client enregistré.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
