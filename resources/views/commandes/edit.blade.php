@extends('layouts.app')

@section('titre', 'Modifier la commande')

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-pencil"></i> Modifier la commande de {{ $commande->client->nom }}</h1>
        @if($commande->paiements->isNotEmpty())
            <small class="text-muted">
                Déjà payé : @fcfa($commande->total_paye) — le nouveau montant ne peut pas être inférieur.
            </small>
        @endif
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('commandes.update', $commande) }}">
            @csrf
            @method('PUT')

            @include('commandes._form')

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ route('commandes.show', $commande) }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
