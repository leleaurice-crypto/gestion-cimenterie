@extends('layouts.app')

@section('content')

<h2>Nouveau Paiement</h2>

<p>
    Client :
    <strong>{{ $commande->client->nom }}</strong>
</p>

<p>
    Montant commande :
    <strong>{{ number_format($commande->montant_total,0,' ',' ') }}</strong>
</p>

<form method="POST" action="/paiements">

    @csrf

    <input type="hidden"
           name="commande_id"
           value="{{ $commande->id }}">

    <div class="mb-3">
        <label>Montant payé</label>

        <input type="number"
               name="montant_paye"
               class="form-control">
    </div>

    <div class="mb-3">
        <label>Commission prélevée</label>

        <input type="number"
               name="commission_prelevee"
               class="form-control">
    </div>

    <div class="mb-3">
        <label>Date paiement</label>

        <input type="date"
               name="date_paiement"
               class="form-control">
    </div>

    <div class="mb-3">
        <label>Observation</label>

        <textarea
            name="observation"
            class="form-control"></textarea>
    </div>

    <button class="btn btn-success">
        Enregistrer
    </button>

</form>

@endsection