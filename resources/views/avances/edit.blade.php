@extends('layouts.app')

@section('title', 'Modifier l\'avance')

@section('content')

<x-page-header titre="Modifier l'avance" :sous-titre="$client->nom.' · versée le '.$avance->date_avance->format('d/m/Y')"
               :fil="['Clients' => route('clients.index'), $client->nom => route('clients.show', $client), 'Modifier l\'avance' => null]" />

@include('avances._form', ['action' => route('avances.update', $avance)])

@endsection
