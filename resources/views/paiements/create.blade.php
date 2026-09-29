@extends('layouts.app')

@section('title', 'Nouveau paiement')

@section('content')

<x-page-header titre="Enregistrer un paiement" :sous-titre="$commande->client->nom"
               :fil="['Commandes' => route('commandes.index'), 'Commande n° '.$commande->id => route('commandes.show', $commande), 'Paiement' => null]" />

@include('paiements._form', ['paiement' => new \App\Models\Paiement(), 'action' => route('paiements.store', $commande)])

@endsection
