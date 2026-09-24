@extends('layouts.app')

@section('titre', 'Modifier le semi '.$semi->numero)

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-pencil"></i> Modifier le semi {{ $semi->numero }}</h1>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('semis.update', $semi) }}">
            @csrf
            @method('PUT')

            @include('semis._form')

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ route('semis.show', $semi) }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
