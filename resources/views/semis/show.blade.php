@extends('layouts.app')

@section('title', 'Semi '.$semi->numero)

@section('content')

@php
    $commandes = $semi->commandes;
    $sacs32 = $commandes->sum(fn ($c) => $c->quantite32 ?? 0);
    $sacs42 = $commandes->sum(fn ($c) => $c->quantite42 ?? 0);
    $ca = $commandes->sum('montant_total');
    $paye = $commandes->sum(fn ($c) => $c->total_paye);
    $reste = $commandes->sum(fn ($c) => $c->reste_a_payer);
@endphp

<x-page-header :titre="'Semi '.$semi->numero" :sous-titre="($semi->client?->nom ?? 'Client à compléter').' · '.$semi->periode->libelle"
               :fil="['Semis' => route('semis.index'), $semi->numero => null]">
    <x-slot:actions>
        <a href="{{ route('semis.edit', $semi) }}" class="btn btn-light"><i class="bi bi-pencil me-1" aria-hidden="true"></i> Modifier</a>
        <a href="{{ route('commandes.create', ['semi' => $semi->id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ajouter une commande</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Livraison" :valeur="$semi->date_livraison?->format('d/m/Y') ?? 'Non définie'" icone="bi-calendar-event" couleur="info"
                     :aide="['livree' => 'Livré', 'a_venir' => 'À venir', 'sans_date' => 'Date à renseigner'][$semi->statut_livraison]" />
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-card__icon icon-soft-primary" aria-hidden="true"><i class="bi bi-box-seam"></i></div>
                <div class="flex-grow-1" style="min-width:0">
                    <div class="stat-card__label">Sacs commandés / chargés</div>
                    <x-chargement-semi :semi="$semi" detaille />
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Chiffre d'affaires" :valeur="format_fcfa($ca)" icone="bi-graph-up-arrow" couleur="success"
                     :aide="'Encaissé : '.format_fcfa($paye)" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Reste à payer" :valeur="format_fcfa($reste)" icone="bi-hourglass-split" couleur="danger" />
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-people" aria-hidden="true"></i> Clients servis ({{ $commandes->pluck('client_id')->unique()->count() }})</h2></div>
    @if($commandes->isEmpty())
        <x-empty-state icone="bi-receipt" titre="Aucune commande sur ce semi">
            <x-slot:action>
                <a href="{{ route('commandes.create', ['semi' => $semi->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ajouter une commande</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards">
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Ciment</th>
                        <th scope="col" class="text-end">Qté 32.5</th>
                        <th scope="col" class="text-end">Qté 42.5</th>
                        <th scope="col" class="text-end">Montant</th>
                        <th scope="col">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($commandes as $commande)
                        <tr>
                            <td class="td-primary"><a href="{{ route('commandes.show', $commande) }}" class="fw-semibold">{{ $commande->client->nom }}</a></td>
                            <td data-label="Ciment"><x-ciment-badges :commande="$commande" /></td>
                            <td data-label="Qté 32.5" class="text-end">{{ $commande->quantite32 ? format_nombre($commande->quantite32) : '—' }}</td>
                            <td data-label="Qté 42.5" class="text-end">{{ $commande->quantite42 ? format_nombre($commande->quantite42) : '—' }}</td>
                            <td data-label="Montant" class="text-end"><x-money :montant="$commande->montant_total" /></td>
                            <td data-label="Statut"><x-statut-badge :statut="$commande->statut" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
