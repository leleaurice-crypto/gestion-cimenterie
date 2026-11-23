@extends('layouts.app')

@section('title', 'Périodes')

@section('content')

<x-page-header titre="Périodes de travail"
               sous-titre="Choisissez le mois sur lequel vous voulez travailler. Toutes les données (semis, commandes, paiements) sont rattachées à une période.">
    <x-slot:actions>
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAnnee">
            <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i> Ajouter une année
        </button>
    </x-slot:actions>
</x-page-header>

@forelse($periodes as $annee => $mois)
    <section class="mb-4" aria-labelledby="annee-{{ $annee }}">
        <h2 id="annee-{{ $annee }}" class="h6 text-uppercase text-secondary mb-3" style="letter-spacing:.06em">{{ $annee }}</h2>

        <div class="row g-3">
            @foreach($mois as $periode)
                <div class="col-6 col-md-4 col-xl-2">
                    <form method="POST" action="{{ route('periodes.choisir') }}">
                        @csrf
                        <input type="hidden" name="periode_id" value="{{ $periode->id }}">
                        <button type="submit" data-no-loading
                                class="periode-tile {{ $periode->estMoisCourant() ? 'is-current' : '' }} {{ $periodeActive?->id === $periode->id ? 'is-selected' : '' }}"
                                @if($periodeActive?->id === $periode->id) aria-current="true" @endif>
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="periode-tile__mois">{{ $periode->nom_mois }}</span>
                                @if($periodeActive?->id === $periode->id)
                                    <i class="bi bi-check-circle-fill text-primary" aria-label="Période active"></i>
                                @endif
                            </div>
                            <div class="periode-tile__meta mt-1">
                                @if($periode->estMoisCourant())
                                    <span class="text-warning fw-semibold">Mois en cours · </span>
                                @endif
                                @if($clotures->has($periode->id))
                                    <span class="text-secondary fw-semibold"><i class="bi bi-lock-fill" aria-hidden="true"></i> Clôturé · </span>
                                @endif
                                {{ $periode->semis_count }} semi{{ $periode->semis_count > 1 ? 's' : '' }}
                            </div>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
@empty
    <div class="card">
        <x-empty-state icone="bi-calendar3" titre="Aucune période">
            Créez les 12 mois d'une année pour commencer à enregistrer des semis et des commandes.
            <x-slot:action>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAnnee">
                    <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i> Ajouter une année
                </button>
            </x-slot:action>
        </x-empty-state>
    </div>
@endforelse

<div class="modal fade" id="modalAnnee" tabindex="-1" aria-labelledby="modalAnneeTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('periodes.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="modalAnneeTitre">Ajouter une année</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <x-form.input name="annee" type="number" label="Année" :value="$anneeSuivante" min="2000" max="2100" required
                              aide="Les 12 mois de l'année seront créés. Les mois déjà existants sont ignorés." />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Créer les périodes</button>
            </div>
        </form>
    </div>
</div>

@if($errors->has('annee'))
    @push('scripts')
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance('#modalAnnee').show());</script>
    @endpush
@endif

@endsection
