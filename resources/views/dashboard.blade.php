@extends('layouts.app')

@section('titre', 'Tableau de bord')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Tableau de bord</h1>
        <p class="text-muted mb-0">Activité de <strong>{{ $periode->libelle }}</strong></p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('semis.create') }}" class="btn btn-primary">
            <i class="bi bi-truck"></i> Nouveau semi
        </a>
        <a href="{{ route('commandes.create') }}" class="btn btn-success">
            <i class="bi bi-plus-circle"></i> Nouvelle commande
        </a>
    </div>
</div>

{{-- Activité --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => '<i class="bi bi-truck"></i> Semis', 'valeur' => $totaux['semis'], 'couleur' => '#6f42c1'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => '<i class="bi bi-box-seam"></i> Commandes', 'valeur' => $totaux['commandes'], 'couleur' => '#0d6efd', 'detail' => $totaux['clients'].' client(s) servi(s)'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => '<i class="bi bi-bag"></i> Sacs vendus', 'valeur' => number_format($totaux['sacs'], 0, ',', ' '), 'couleur' => '#fd7e14', 'detail' => '32.5 : '.$totaux['sacs32'].' · 42.5 : '.$totaux['sacs42']])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => '<i class="bi bi-graph-up"></i> Chiffre d\'affaires', 'valeur' => number_format($totaux['chiffre_affaires'], 0, ',', ' ').' F', 'couleur' => '#198754'])
    </div>
</div>

{{-- Argent des clients --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-cash-stack"></i> Encaissé', 'valeur' => number_format($totaux['paye'], 0, ',', ' ').' FCFA', 'couleur' => '#198754', 'detail' => 'Somme de tous les paiements des clients'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-hourglass-split"></i> Reste à encaisser', 'valeur' => number_format($totaux['reste'], 0, ',', ' ').' FCFA', 'couleur' => '#dc3545', 'detail' => 'Chiffre d\'affaires − encaissé'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-bank"></i> Montant banque', 'valeur' => number_format($totaux['banque'], 0, ',', ' ').' FCFA', 'couleur' => '#212529', 'detail' => 'Encaissé − commission prélevée'])
    </div>
</div>

{{-- Commission --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-percent"></i> Commission totale', 'valeur' => number_format($totaux['commission'], 0, ',', ' ').' FCFA', 'couleur' => '#ffc107', 'detail' => 'Sacs vendus × commission par sac'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-wallet2"></i> Commission prélevée', 'valeur' => number_format($totaux['commission_prelevee'], 0, ',', ' ').' FCFA', 'couleur' => '#20c997', 'detail' => 'Déjà retenue sur les paiements'])
    </div>
    <div class="col-md-4">
        @include('partials.kpi', ['label' => '<i class="bi bi-hourglass"></i> Commission restante', 'valeur' => number_format($totaux['reste_commission'], 0, ',', ' ').' FCFA', 'couleur' => '#adb5bd', 'detail' => 'Commission totale − prélevée'])
    </div>
</div>

<div class="row g-3">
    {{-- Répartition des commandes --}}
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">État des commandes</div>
            <div class="list-group list-group-flush">
                <a href="{{ route('commandes.index', ['statut' => 'payee']) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span><i class="bi bi-check-circle text-success"></i> Payées</span>
                    <strong>{{ $statuts['payee'] ?? 0 }}</strong>
                </a>
                <a href="{{ route('commandes.index', ['statut' => 'partielle']) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span><i class="bi bi-hourglass-split text-warning"></i> Partielles</span>
                    <strong>{{ $statuts['partielle'] ?? 0 }}</strong>
                </a>
                <a href="{{ route('commandes.index', ['statut' => 'impayee']) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span><i class="bi bi-x-circle text-danger"></i> Impayées</span>
                    <strong>{{ $statuts['impayee'] ?? 0 }}</strong>
                </a>
            </div>
        </div>
    </div>

    {{-- Qui doit de l'argent ? --}}
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Clients qui doivent encore payer</div>

            @if($debiteurs->isEmpty())
                <div class="card-body text-muted">
                    <i class="bi bi-emoji-smile"></i> Aucune dette pour cette période.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Client</th>
                                <th>Semi</th>
                                <th class="montant">Reste à payer</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($debiteurs as $commande)
                                <tr>
                                    <td>{{ $commande->client->nom }}</td>
                                    <td>{{ $commande->semi->numero }}</td>
                                    <td class="montant text-danger fw-semibold">@fcfa($commande->reste_a_payer)</td>
                                    <td class="text-end">
                                        <a href="{{ route('paiements.create', $commande) }}" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-cash-coin"></i> Paiement
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection
