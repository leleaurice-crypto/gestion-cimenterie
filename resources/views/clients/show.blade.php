@extends('layouts.app')

@section('titre', $client->nom)

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="{{ route('clients.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Tous les clients</a>
        <h1 class="h3 fw-bold mb-0">{{ $client->nom }}</h1>
        <p class="text-muted mb-0">
            <a href="tel:{{ $client->telephone }}" class="text-decoration-none">{{ $client->telephone }}</a> · {{ $client->quartier }}
        </p>
    </div>
    <a href="{{ route('clients.edit', $client) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Modifier</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Commandes', 'valeur' => $commandes->count(), 'couleur' => '#0d6efd'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Total acheté', 'valeur' => number_format($commandes->sum('montant_total'), 0, ',', ' ').' F', 'couleur' => '#198754'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Total payé', 'valeur' => number_format($commandes->sum('total_paye'), 0, ',', ' ').' F', 'couleur' => '#20c997'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Doit encore', 'valeur' => number_format($commandes->sum('reste_a_payer'), 0, ',', ' ').' F', 'couleur' => '#dc3545'])
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">Historique des commandes (tous les mois)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Période</th>
                    <th>Semi</th>
                    <th>Ciment</th>
                    <th class="text-end">Sacs</th>
                    <th class="montant">Montant</th>
                    <th class="montant">Reste</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($commandes as $commande)
                    <tr>
                        <td>{{ $commande->semi->periode->libelle }}</td>
                        <td>{{ $commande->semi->numero }}</td>
                        <td>@include('partials.ciment')</td>
                        <td class="text-end">{{ $commande->quantite_totale }}</td>
                        <td class="montant">@fcfa($commande->montant_total)</td>
                        <td class="montant text-danger">@fcfa($commande->reste_a_payer)</td>
                        <td>@include('partials.statut')</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aucune commande pour ce client.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
