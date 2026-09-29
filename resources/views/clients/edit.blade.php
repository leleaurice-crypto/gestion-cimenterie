@extends('layouts.app')

@section('title', 'Modifier le client')

@section('content')

<x-page-header titre="Modifier le client" :sous-titre="$client->nom"
               :fil="['Clients' => route('clients.index'), $client->nom => route('clients.show', $client), 'Modifier' => null]" />

@include('clients._form', ['action' => route('clients.update', $client)])

@endsection
