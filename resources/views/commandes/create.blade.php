@extends('layouts.app')

@section('titre', 'Nouvelle commande')

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-box-seam"></i> Nouvelle commande</h1>
        <small class="text-muted">Période {{ $periodeActive->libelle }} — les prix sont pré-remplis avec ceux de la dernière commande.</small>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('commandes.store') }}">
            @csrf

            @include('commandes._form')

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer la commande</button>
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
