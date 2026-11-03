@extends('layouts.app')

@section('title', 'Rapport mensuel')

@section('content')

<x-page-header titre="Rapport mensuel des ventes" :sous-titre="'Pour '.config('cimenterie.nom').' · '.$periode->libelle"
               :fil="['Tableau de bord' => route('dashboard'), 'Rapport mensuel' => null]" />

@if($aCompleter->isNotEmpty())
    <div class="alert alert-warning d-flex gap-2">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div>
            {{ $aCompleter->count() }} bordereau(x) incomplet(s) (client, date, chargement ou commande manquant) :
            @foreach($aCompleter as $semi)
                <a href="{{ route('semis.edit', $semi) }}" class="fw-semibold">{{ $semi->numero }}</a>@if(! $loop->last), @endif
            @endforeach
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Bordereaux" :valeur="$bordereaux->count()" icone="bi-file-earmark-text" couleur="info" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Sacs distribués" :valeur="format_nombre($totaux['sacs'])" icone="bi-box-seam" couleur="primary" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Total en tonnes" :valeur="str_replace('.', ',', (string) round($totaux['tonnes'], 2)).' t'" icone="bi-truck" couleur="warning" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card libelle="Montant cimenterie" :valeur="format_fcfa($totaux['montant'])" icone="bi-bank" couleur="success" />
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-download" aria-hidden="true"></i> Télécharger ou imprimer le rapport</h2></div>
    <div class="card-body">
        <form method="GET" action="{{ route('rapport.excel') }}" novalidate>
            <div class="row">
                <div class="col-md-4">
                    <x-form.input name="objectif" label="Objectif de vente mensuel" type="number" min="0" step="any" inputmode="decimal"
                                  suffixe="tonnes" aide="Facultatif : le pourcentage de réalisation est alors calculé." />
                </div>
                <div class="col-md-8">
                    <x-form.textarea name="remarques" label="Notes et remarques du marché et pratiques des concurrents" rows="2" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary" @disabled($bordereaux->isEmpty())>
                <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Télécharger le rapport (.xlsx)
            </button>
            <button type="submit" class="btn btn-outline-primary" formaction="{{ route('rapport.imprimer') }}" formtarget="_blank" @disabled($bordereaux->isEmpty())>
                <i class="bi bi-printer me-1" aria-hidden="true"></i> Imprimer le rapport
            </button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-table" aria-hidden="true"></i> Aperçu</h2></div>
    @if($bordereaux->isEmpty())
        <x-empty-state icone="bi-file-earmark-text" titre="Aucun bordereau sur cette période">
            Chaque semi enregistré correspond à un bordereau de livraison de la cimenterie.
            <x-slot:action>
                <a href="{{ route('semis.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ajouter un semi</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover table-cards">
                <thead>
                    <tr>
                        <th scope="col">SN</th>
                        <th scope="col">Client</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Date</th>
                        <th scope="col">N° du B.L</th>
                        <th scope="col" class="text-end">Quantité</th>
                        <th scope="col">Types</th>
                        <th scope="col">Destination</th>
                        <th scope="col" class="text-end">Prix</th>
                        <th scope="col" class="text-end">Montant</th>
                        <th scope="col">N° du BV</th>
                        <th scope="col">Mode achat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bordereaux as $semi)
                        <tr>
                            <td data-label="SN">{{ $loop->iteration }}</td>
                            <td class="td-primary">
                                @if($semi->client)
                                    <a href="{{ route('clients.show', $semi->client) }}" class="fw-semibold">{{ $semi->client->nom }}</a>
                                @else
                                    <span class="text-danger">À compléter</span>
                                @endif
                            </td>
                            <td data-label="Contact">{{ $semi->client?->telephone }}</td>
                            <td data-label="Date">{{ $semi->date_livraison?->format('d/m/Y') ?? '—' }}</td>
                            <td data-label="N° du B.L"><a href="{{ route('semis.show', $semi) }}">{{ $semi->numero }}</a></td>
                            <td data-label="Quantité" class="text-end tabular-nums">{{ str_replace('.', ',', (string) round($semi->tonnes, 2)) }} t</td>
                            <td data-label="Types">{{ \App\Services\RapportMensuel::types($semi) ?: '—' }}</td>
                            <td data-label="Destination">{{ mb_strtoupper(config('cimenterie.destination')) }}</td>
                            <td data-label="Prix" class="text-end tabular-nums">{{ \App\Services\RapportMensuel::prix($semi) ?: '—' }}</td>
                            <td data-label="Montant" class="text-end"><x-money :montant="$semi->montant_cimenterie" /></td>
                            <td data-label="N° du BV" class="small">{{ $rapport->referencesBv($semi) ?: '—' }}</td>
                            <td data-label="Mode achat">{{ $rapport->modeAchat($semi) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
