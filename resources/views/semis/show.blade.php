@extends('layouts.app')

@section('titre', 'Semi '.$semi->numero)

@section('content')

@php $commandes = $semi->commandes; @endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="{{ route('semis.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Tous les semis</a>
        <h1 class="h3 fw-bold mb-0">Semi {{ $semi->numero }}</h1>
        <p class="text-muted mb-0">
            {{ $semi->nom }}
            · {{ $semi->periode->libelle }}
            @if($semi->date_livraison) · livré le {{ $semi->date_livraison->format('d/m/Y') }} @endif
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('commandes.create', ['semi_id' => $semi->id]) }}" class="btn btn-success">
            <i class="bi bi-plus-circle"></i> Ajouter une commande
        </a>
        <a href="{{ route('semis.edit', $semi) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Modifier</a>
        <form method="POST" action="{{ route('semis.destroy', $semi) }}"
              onsubmit="return confirm('Supprimer le semi {{ $semi->numero }} ?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" @disabled($commandes->isNotEmpty())
                    title="{{ $commandes->isNotEmpty() ? 'Supprimez d\'abord les commandes de ce semi' : 'Supprimer' }}">
                <i class="bi bi-trash"></i>
            </button>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Sacs', 'valeur' => $commandes->sum('quantite_totale'), 'couleur' => '#fd7e14'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Montant', 'valeur' => number_format($commandes->sum('montant_total'), 0, ',', ' ').' F', 'couleur' => '#198754'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Encaissé', 'valeur' => number_format($commandes->sum('total_paye'), 0, ',', ' ').' F', 'couleur' => '#0d6efd'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Reste à payer', 'valeur' => number_format($commandes->sum('reste_a_payer'), 0, ',', ' ').' F', 'couleur' => '#dc3545'])
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">Clients servis par ce semi</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Client</th>
                    <th>Ciment</th>
                    <th class="text-end">Sacs 32.5</th>
                    <th class="text-end">Sacs 42.5</th>
                    <th class="montant">Montant</th>
                    <th class="montant">Payé</th>
                    <th class="montant">Reste</th>
                    <th>Statut</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($commandes as $commande)
                    <tr>
                        <td><a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->client->nom }}</a></td>
                        <td>@include('partials.ciment')</td>
                        <td class="text-end">{{ $commande->ciment32 ? $commande->quantite32 : '—' }}</td>
                        <td class="text-end">{{ $commande->ciment42 ? $commande->quantite42 : '—' }}</td>
                        <td class="montant">@fcfa($commande->montant_total)</td>
                        <td class="montant text-success">@fcfa($commande->total_paye)</td>
                        <td class="montant text-danger">@fcfa($commande->reste_a_payer)</td>
                        <td>@include('partials.statut')</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('commandes.show', $commande) }}" class="btn btn-sm btn-outline-primary" title="Ouvrir"><i class="bi bi-eye"></i></a>
                            @if($commande->reste_a_payer > 0)
                                <a href="{{ route('paiements.create', $commande) }}" class="btn btn-sm btn-outline-success" title="Enregistrer un paiement"><i class="bi bi-cash-coin"></i></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            Aucune commande sur ce semi.
                            <a href="{{ route('commandes.create', ['semi_id' => $semi->id]) }}">Ajouter la première commande</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
