@extends('layouts.app')

@section('title', 'Nouvelle avance')

@section('content')

<x-page-header titre="Enregistrer une avance" :sous-titre="$client->nom"
               :fil="['Clients' => route('clients.index'), $client->nom => route('clients.show', $client), 'Nouvelle avance' => null]" />

@include('avances._form', ['action' => route('avances.store', $client)])

@endsection
