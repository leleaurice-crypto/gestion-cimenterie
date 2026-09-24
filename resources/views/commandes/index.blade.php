@extends('layouts.app')

@section('titre', 'Commandes')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Commandes</h1>
        <p class="text-muted mb-0">{{ $periodeActive->libelle }}</p>
    </div>
    <a href="{{ route('commandes.create') }}" class="btn btn-success"><i class="bi bi-plus-circle"></i> Nouvelle commande</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Chiffre d\'affaires', 'valeur' => number_format($totaux['chiffre_affaires'], 0, ',', ' ').' F', 'couleur' => '#198754', 'detail' => $totaux['commandes'].' commande(s)'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Encaissé', 'valeur' => number_format($totaux['paye'], 0, ',', ' ').' F', 'couleur' => '#0d6efd'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Reste à encaisser', 'valeur' => number_format($totaux['reste'], 0, ',', ' ').' F', 'couleur' => '#dc3545'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.kpi', ['label' => 'Banque', 'valeur' => number_format($totaux['banque'], 0, ',', ' ').' F', 'couleur' => '#212529', 'detail' => 'Commission restante : '.number_format($totaux['reste_commission'], 0, ',', ' ').' F'])
    </div>
</div>

<ul class="nav nav-pills mb-3">
    @foreach(['' => 'Toutes', 'impayee' => 'Impayées', 'partielle' => 'Partielles', 'payee' => 'Payées'] as $cle => $libelle)
        <li class="nav-item">
            <a class="nav-link @if((string) $statut === $cle) active @endif"
               href="{{ route('commandes.index', $cle ? ['statut' => $cle] : []) }}">{{ $libelle }}</a>
        </li>
    @endforeach
</ul>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Client</th>
                    <th>Semi</th>
                    <th>Ciment</th>
                    <th class="text-end">Sacs</th>
                    <th class="montant">Montant</th>
                    <th class="montant">Payé</th>
                    <th class="montant">Reste</th>
                    <th class="montant">Commission<br><small class="text-muted fw-normal">prélevée / totale</small></th>
                    <th>Statut</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($commandes as $commande)
                    <tr>
                        <td><a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->client->nom }}</a></td>
                        <td><a href="{{ route('semis.show', $commande->semi) }}" class="text-decoration-none">{{ $commande->semi->numero }}</a></td>
                        <td>@include('partials.ciment')</td>
                        <td class="text-end">{{ $commande->quantite_totale }}</td>
                        <td class="montant">@fcfa($commande->montant_total)</td>
                        <td class="montant text-success">@fcfa($commande->total_paye)</td>
                        <td class="montant text-danger">@fcfa($commande->reste_a_payer)</td>
                        <td class="montant small">
                            {{ number_format($commande->commission_prelevee, 0, ',', ' ') }} /
                            {{ number_format($commande->commission_totale, 0, ',', ' ') }}
                        </td>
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
                        <td colspan="10" class="text-center text-muted py-4">Aucune commande à afficher.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
