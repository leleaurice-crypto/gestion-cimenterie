@extends('layouts.app')

@section('titre', 'Périodes')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Choisir une période de travail</h1>
        <p class="text-muted mb-0">Toutes les saisies (semis, commandes, paiements) sont rangées dans le mois choisi.</p>
    </div>

    <form method="POST" action="{{ route('periodes.annee') }}">
        @csrf
        <button class="btn btn-outline-secondary">
            <i class="bi bi-calendar-plus"></i> Ajouter l'année suivante
        </button>
    </form>
</div>

@foreach($periodes as $annee => $mois)
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0 fw-bold">{{ $annee }}</h2>
        </div>

        <div class="card-body">
            <div class="row g-3">
                @foreach($mois as $periode)
                    @php
                        $resume = $resumes->get($periode->id);
                        $estActive = $periode->id == $periodeActiveId;
                        $estCourante = $periode->annee == now()->year && $periode->mois == now()->month;
                    @endphp

                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ route('periodes.choisir', $periode) }}"
                           class="card h-100 text-decoration-none {{ $estActive ? 'border-primary border-2' : '' }}">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h3 class="h6 fw-bold mb-2 text-dark">{{ $periode->nom_mois }}</h3>
                                    @if($estActive)
                                        <span class="badge text-bg-primary">En cours</span>
                                    @elseif($estCourante)
                                        <span class="badge text-bg-light border">Ce mois-ci</span>
                                    @endif
                                </div>

                                @if($resume)
                                    <div class="small text-muted">
                                        {{ $resume->nombre }} commande(s) · {{ $periode->semis_count }} semi(s)
                                    </div>
                                    <div class="fw-semibold text-success">@fcfa($resume->chiffre)</div>
                                @elseif($periode->semis_count)
                                    <div class="small text-muted">{{ $periode->semis_count }} semi(s), aucune commande</div>
                                @else
                                    <div class="small text-muted">Aucune activité</div>
                                @endif
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach

@endsection
