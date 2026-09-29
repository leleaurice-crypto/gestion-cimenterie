@extends('layouts.app')

@section('title', 'Modifier un paiement')

@section('content')

<x-page-header titre="Modifier un paiement" :sous-titre="$paiement->commande->client->nom.' · paiement du '.$paiement->date_paiement->format('d/m/Y')"
               :fil="['Commandes' => route('commandes.index'), 'Commande n° '.$paiement->commande_id => route('commandes.show', $paiement->commande_id), 'Modifier le paiement' => null]" />

@include('paiements._form', ['commande' => $paiement->commande, 'action' => route('paiements.update', $paiement)])

@endsection
