@extends('layouts.app')

@section('title', 'Modifier la commande')

@section('content')

<x-page-header titre="Modifier la commande" :sous-titre="$commande->client->nom.' · Semi '.$commande->semi->numero"
               :fil="['Commandes' => route('commandes.index'), 'Commande n° '.$commande->id => route('commandes.show', $commande), 'Modifier' => null]" />

@if($commande->paiements()->exists())
    <div class="alert alert-info d-flex gap-2 align-items-start">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <div>Cette commande a déjà des paiements. Si le nouveau montant total est inférieur au montant déjà payé, le reste à payer deviendra négatif.</div>
    </div>
@endif

@include('commandes._form', ['action' => route('commandes.update', $commande)])

@endsection
