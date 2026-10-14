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
        <x-stat-card libelle="Bordereau au nom de" :valeur="$semi->client?->nom ?? 'À compléter'" icone="bi-file-earmark-text" couleur="info"
                     :aide="($semi->date_livraison ? 'Du '.$semi->date_livraison->format('d/m/Y') : 'Date à renseigner')
                         .($semi->chargementRenseigne() ? ' · Cimenterie : '.format_fcfa($semi->montant_cimenterie) : '')" />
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

{{-- Compte cimenterie : ce que la cimenterie attend pour ce bordereau et les BV qui le paient --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <h2 class="card-title-sm"><i class="bi bi-bank" aria-hidden="true"></i> Compte cimenterie</h2>
        <x-statut-cimenterie :statut="$compte['statut']" />
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <dl class="row money-summary mb-0">
                    <dt class="col-7">Dû à la cimenterie<div class="small fw-normal">Sacs chargés × prix cimenterie</div></dt>
                    <dd class="col-5"><x-money :montant="$compte['du']" /></dd>

                    @foreach($compte['versements'] as $versement)
                        <dt class="col-7 fw-normal">
                            BV n° {{ $versement->numero_bv }} <span class="small text-secondary">· {{ $versement->date_versement->format('d/m/Y') }}</span>
                            @if($versement->paiement)
                                <div class="small text-secondary">Paiement de {{ $versement->paiement->commande->client->nom }}</div>
                            @elseif($versement->observation)
                                <div class="small text-secondary">{{ $versement->observation }}</div>
                            @endif
                        </dt>
                        <dd class="col-5 text-success">
                            <x-money :montant="$versement->montant" />
                            <div class="table-actions justify-content-end mt-1">
                                <a href="{{ route('versements.edit', $versement) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le BV" title="Modifier"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                <x-delete-button :action="route('versements.destroy', $versement)" titre="Supprimer ce BV ?"
                                                 :message="'Le BV n° '.$versement->numero_bv.' sera supprimé.'" />
                            </div>
                        </dd>
                    @endforeach

                    @foreach($compte['reports'] as $report)
                        <dt class="col-7 fw-normal">Report d'avoir <div class="small text-secondary">Excédent du BV n° {{ $report['numero_bv'] }}</div></dt>
                        <dd class="col-5 text-success"><x-money :montant="$report['montant']" /></dd>
                    @endforeach

                    <dt class="col-7 border-top pt-2 mt-1">Reste à verser</dt>
                    <dd class="col-5 border-top pt-2 mt-1 {{ $compte['reste'] > 0 ? 'text-danger' : '' }}"><x-money :montant="$compte['reste']" /></dd>

                    @if($compte['excedent'] > 0)
                        <dt class="col-7 fw-normal">Versé en trop<div class="small text-secondary">Paiera les livraisons suivantes</div></dt>
                        <dd class="col-5 text-info"><x-money :montant="$compte['excedent']" /></dd>
                    @endif
                </dl>
                @if($compte['statut'] === 'a_completer')
                    <p class="small text-warning mt-3 mb-0"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        Renseignez le chargement et le prix cimenterie du bordereau pour connaître le montant dû.</p>
                @endif
            </div>

            <div class="col-12 col-lg-6">
                <h3 class="h6 mb-3">Ajouter un BV</h3>
                <form method="POST" action="{{ route('versements.store', $semi) }}" novalidate>
                    @csrf
                    @include('versements._champs', [
                        'versement' => new \App\Models\Versement(),
                        'aide' => $compte['reste'] > 0 ? 'Reste à verser : '.format_fcfa($compte['reste']).'. Un montant supérieur paiera les livraisons suivantes.' : null,
                    ])
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Enregistrer le BV</button>
                </form>
            </div>
        </div>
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
