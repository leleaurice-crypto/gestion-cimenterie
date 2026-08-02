@extends('layouts.app')

@section('content')

<div class="container">

<div class="card shadow">

<div class="card-header bg-warning text-dark">

<h4>Modifier un paiement</h4>

</div>

<div class="card-body">

<form method="POST" action="/paiements/{{ $paiement->id }}">

@csrf
@method('PUT')

<div class="mb-3">

<label>Montant payé</label>

<input
type="number"
name="montant_paye"
class="form-control"
value="{{ $paiement->montant_paye }}">

</div>

<div class="mb-3">

<label>Commission prélevée</label>

<input
type="number"
name="commission_prelevee"
class="form-control"
value="{{ $paiement->commission_prelevee }}">

</div>

<button class="btn btn-success">

💾 Enregistrer

</button>

<a href="/commandes/{{ $paiement->commande_id }}"
class="btn btn-secondary">

Annuler

</a>

</form>

</div>

</div>

</div>

@endsection