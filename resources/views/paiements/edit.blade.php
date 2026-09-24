@extends('layouts.app')

@section('titre', 'Modifier un paiement')

@section('content')

<a href="{{ route('commandes.show', $commande) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Retour à la commande</a>
<h1 class="h3 fw-bold mb-3">Modifier le paiement du {{ $paiement->date_paiement->format('d/m/Y') }}</h1>

@include('paiements._commande')

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('paiements.update', $paiement) }}">
            @csrf
            @method('PUT')

            @include('paiements._form', [
                'resteMax' => $commande->reste_a_payer + $paiement->montant_paye,
                'commissionMax' => $commande->reste_commission + $paiement->commission_prelevee,
            ])

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success btn-lg"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ route('commandes.show', $commande) }}" class="btn btn-outline-secondary btn-lg">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
