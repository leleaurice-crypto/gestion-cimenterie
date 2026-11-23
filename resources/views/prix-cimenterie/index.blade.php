@extends('layouts.app')

@section('title', 'Prix cimenterie')

@section('content')

<x-page-header titre="Prix cimenterie"
               sous-titre="Prix d'un sac à la cimenterie. Il figure dans le rapport mensuel, et la commission de chaque commande en découle : prix de vente − prix cimenterie."
               :fil="['Prix cimenterie' => null]" />

<div class="row g-3 mb-4">
    @foreach(\App\Models\PrixCimenterie::TYPES as $type => $libelle)
        <div class="col-6">
            <x-stat-card :libelle="$libelle.' — en vigueur'"
                         :valeur="$enVigueur[$type] ? format_fcfa($enVigueur[$type]->prix) : 'Non saisi'"
                         icone="bi-tags" :couleur="$enVigueur[$type] ? 'primary' : 'danger'"
                         :aide="$enVigueur[$type] ? 'Depuis le '.$enVigueur[$type]->date_application->format('d/m/Y') : 'Ajoutez-le pour pouvoir saisir des commandes'" />
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nouveau prix</h2></div>
            <div class="card-body">
                <x-form.errors />
                <p class="small text-secondary">Quand la cimenterie change son prix, ajoutez le nouveau prix avec sa date : les anciens bordereaux gardent l'ancien prix.</p>
                @include('prix-cimenterie._form', ['action' => route('prix-cimenterie.store'), 'prix' => $nouveau])
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-clock-history" aria-hidden="true"></i> Historique des prix</h2></div>
            @if($prix->isEmpty())
                <x-empty-state icone="bi-tags" titre="Aucun prix enregistré">
                    Saisissez le prix d'un sac de CPJ 32.5 et de CPJ 42.5 à la cimenterie.
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-app table-cards">
                        <thead>
                            <tr>
                                <th scope="col">Type</th>
                                <th scope="col">À partir du</th>
                                <th scope="col" class="text-end">Prix / sac</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($prix as $ligne)
                                <tr>
                                    <td class="td-primary">
                                        <span class="badge-ciment ciment-{{ $ligne->type }}">{{ $ligne->type === '32' ? '32.5' : '42.5' }}</span>
                                        @if($enVigueur[$ligne->type]?->is($ligne))
                                            <span class="badge text-bg-success ms-1">En vigueur</span>
                                        @elseif($ligne->date_application->isFuture())
                                            <span class="badge text-bg-info ms-1">À venir</span>
                                        @endif
                                    </td>
                                    <td data-label="À partir du">{{ $ligne->date_application->format('d/m/Y') }}</td>
                                    <td data-label="Prix / sac" class="text-end fw-semibold"><x-money :montant="$ligne->prix" /></td>
                                    <td class="text-end">
                                        <div class="table-actions">
                                            <a href="{{ route('prix-cimenterie.edit', $ligne) }}" class="btn btn-sm btn-light btn-icon" aria-label="Modifier le prix" title="Modifier">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                            </a>
                                            <x-delete-button :action="route('prix-cimenterie.destroy', $ligne)" titre="Supprimer ce prix ?"
                                                             :message="'Le prix de '.format_fcfa($ligne->prix).' ('.$ligne->libelle_type.', à partir du '.$ligne->date_application->format('d/m/Y').') sera supprimé. Les commandes déjà enregistrées gardent leur commission.'" />
                                        </div>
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
