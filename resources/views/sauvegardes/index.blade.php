@extends('layouts.app')

@section('title', 'Sauvegardes')

@section('content')

<x-page-header titre="Sauvegardes"
               sous-titre="Toutes les données de l'application (tous les commerciaux) dans un fichier Excel, une feuille par rubrique. Une sauvegarde est faite automatiquement chaque mois."
               :fil="['Sauvegardes' => null]">
    <x-slot:actions>
        <form method="POST" action="{{ route('sauvegardes.store') }}">
            @csrf
            <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-arrow-down me-1" aria-hidden="true"></i> Sauvegarder maintenant</button>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="card">
    @if($sauvegardes->isEmpty())
        <x-empty-state icone="bi-archive" titre="Aucune sauvegarde">
            La sauvegarde du mois sera créée automatiquement.
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-app table-cards">
                <thead>
                    <tr>
                        <th scope="col">Fichier</th>
                        <th scope="col">Créé le</th>
                        <th scope="col" class="text-end">Taille</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Télécharger</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sauvegardes as $sauvegarde)
                        <tr>
                            <td class="td-primary fw-semibold">
                                {{ $sauvegarde['nom'] }}
                                @if(preg_match('/^sauvegarde-\d{4}-\d{2}\.xlsx$/', $sauvegarde['nom']))
                                    <span class="badge text-bg-light ms-1">Mensuelle</span>
                                @endif
                            </td>
                            <td data-label="Créé le">{{ $sauvegarde['date']->format('d/m/Y à H:i') }}</td>
                            <td data-label="Taille" class="text-end">{{ number_format($sauvegarde['taille'] / 1024, 0, ',', ' ') }} Ko</td>
                            <td class="text-end">
                                <a href="{{ route('sauvegardes.show', $sauvegarde['nom']) }}" class="btn btn-sm btn-light">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i> Télécharger
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<p class="small text-secondary mt-3">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    Téléchargez la sauvegarde de chaque mois et gardez-la sur votre ordinateur ou une clé USB : si le serveur avait un problème, vos données seraient dans ce fichier.
</p>

@endsection
