@extends('layouts.app')

@section('content')

<div class="card">
    <div class="card-header">
        Ajouter un client
    </div>

    <div class="card-body">

        <form method="POST" action="/clients">
            @csrf

            <div class="mb-3">
                <label class="form-label">Nom</label>
                <input type="text" name="nom" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Quartier</label>
                <input type="text" name="quartier" class="form-control" required>
            </div>

            <button class="btn btn-success">
                Enregistrer
            </button>

            <a href="/clients" class="btn btn-secondary">
                Retour
            </a>

        </form>

    </div>
</div>

@endsection