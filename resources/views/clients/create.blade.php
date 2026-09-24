@extends('layouts.app')

@section('titre', 'Nouveau client')

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-person-plus"></i> Nouveau client</h1>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('clients.store') }}">
            @csrf

            @if($retour)
                <input type="hidden" name="retour" value="{{ $retour }}">
            @endif

            @include('clients._form', ['client' => new \App\Models\Client])

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ $retour ?? route('clients.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
