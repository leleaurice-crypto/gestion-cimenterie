@extends('layouts.app')

@section('titre', 'Semis')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Semis</h1>
        <p class="text-muted mb-0">Camions livrés en {{ $periodeActive->libelle }}</p>
    </div>
    <a href="{{ route('semis.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nouveau semi</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Numéro</th>
                    <th>Nom</th>
                    <th>Livraison</th>
                    <th class="text-center">Commandes</th>
                    <th class="text-end">Sacs</th>
                    <th class="montant">Montant</th>
                    <th class="montant">Reste à payer</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($semis as $semi)
                    <tr>
                        <td><a href="{{ route('semis.show', $semi) }}" class="fw-semibold">{{ $semi->numero }}</a></td>
                        <td>{{ $semi->nom }}</td>
                        <td>{{ $semi->date_livraison?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-center"><span class="badge text-bg-secondary">{{ $semi->commandes->count() }}</span></td>
                        <td class="text-end">{{ $semi->commandes->sum('quantite_totale') }}</td>
                        <td class="montant">@fcfa($semi->commandes->sum('montant_total'))</td>
                        <td class="montant text-danger">@fcfa($semi->commandes->sum('reste_a_payer'))</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('semis.show', $semi) }}" class="btn btn-sm btn-outline-primary" title="Ouvrir"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('commandes.create', ['semi_id' => $semi->id]) }}" class="btn btn-sm btn-outline-success" title="Ajouter une commande"><i class="bi bi-plus-lg"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Aucun semi pour cette période.
                            <a href="{{ route('semis.create') }}">Enregistrer le premier semi</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
