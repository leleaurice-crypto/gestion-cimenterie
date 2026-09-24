@extends('layouts.app')

@section('titre', 'Nouveau semi')

@section('content')

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0 fw-bold"><i class="bi bi-truck"></i> Nouveau semi</h1>
        <small class="text-muted">Enregistré dans la période {{ $periodeActive->libelle }}</small>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('semis.store') }}">
            @csrf

            @include('semis._form', ['semi' => new \App\Models\Semi(['date_livraison' => now()])])

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> Enregistrer</button>
                <a href="{{ route('semis.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

@endsection
