@extends('layouts.app')

@section('titre', 'Paiements')

@section('content')

<div class="mb-3">
    <h1 class="h3 fw-bold mb-0">Paiements</h1>
    <p class="text-muted mb-0">
        Paiements des commandes de {{ $periodeActive->libelle }}.
        Pour ajouter un paiement, ouvrez la commande concernée.
    </p>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        @include('partials.kpi', ['label' => 'Total encaissé', 'valeur' => number_format($totaux['paye'], 0, ',', ' ').' FCFA', 'couleur' => '#198754', 'detail' => $paiements->count().' paiement(s)'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => 'Commission prélevée', 'valeur' => number_format($totaux['commission'], 0, ',', ' ').' FCFA', 'couleur' => '#20c997'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => 'Montant banque', 'valeur' => number_format($totaux['banque'], 0, ',', ' ').' FCFA', 'couleur' => '#212529'])
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Semi</th>
                    <th class="montant">Montant payé</th>
                    <th class="montant">Commission</th>
                    <th class="montant">Banque</th>
                    <th>Observation</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($paiements as $paiement)
                    <tr>
                        <td>{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                        <td><a href="{{ route('commandes.show', $paiement->commande) }}">{{ $paiement->commande->client->nom }}</a></td>
                        <td>{{ $paiement->commande->semi->numero }}</td>
                        <td class="montant">@fcfa($paiement->montant_paye)</td>
                        <td class="montant">@fcfa($paiement->commission_prelevee)</td>
                        <td class="montant">@fcfa($paiement->montant_banque)</td>
                        <td class="small">{{ $paiement->observation }}</td>
                        <td class="text-end">
                            <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Aucun paiement pour cette période.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
