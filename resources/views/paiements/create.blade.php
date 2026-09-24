@extends('layouts.app')

@section('titre', 'Nouveau paiement')

@section('content')

<a href="{{ route('commandes.show', $commande) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Retour à la commande</a>
<h1 class="h3 fw-bold mb-3">Nouveau paiement</h1>

@include('paiements._commande')

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('paiements.store', $commande) }}">
            @csrf

            @include('paiements._form', [
                'resteMax' => $commande->reste_a_payer,
                'commissionMax' => $commande->reste_commission,
            ])

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success btn-lg"><i class="bi bi-check-lg"></i> Enregistrer le paiement</button>
                <a href="{{ route('commandes.show', $commande) }}" class="btn btn-outline-secondary btn-lg">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
