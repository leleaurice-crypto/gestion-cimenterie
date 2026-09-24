@extends('layouts.app')

@section('titre', 'Modifier '.$client->nom)

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-pencil"></i> Modifier le client {{ $client->nom }}</h1>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('clients.update', $client) }}">
            @csrf
            @method('PUT')

            @include('clients._form')

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ route('clients.show', $client) }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
