@extends('layouts.app')

@section('content')

<div class="card">

    <div class="card-header">
        Ajouter un Semi
    </div>

    <div class="card-body">

        <form method="POST" action="/semis">

            @csrf

            <div class="mb-3">
                <label class="form-label">
                    Numéro du Semi
                </label>

                <input
                    type="text"
                    name="numero"
                    class="form-control"
                    required>
            </div>

             <div class="mb-3">

<label class="form-label">
    Période
</label>

<select name="periode_id" class="form-control">

@foreach($periodes as $periode)

<option value="{{ $periode->id }}">

{{ $periode->nom_mois }} {{ $periode->annee }}

</option>

@endforeach

</select>

</div>

            <div class="mb-3">
                <label class="form-label">
                    Nom du Semi
                </label>

                <input
                    type="text"
                    name="nom"
                    class="form-control"
                    required>
            </div>
           

<div class="mb-3">

<label class="form-label">
Date de livraison
</label>

<input 
type="date"
name="date_livraison"
class="form-control">

</div>

            <button class="btn btn-success">
                Enregistrer
            </button>

            <a href="/semis" class="btn btn-secondary">
                Retour
            </a>

        </form>

    </div>

</div>

@endsection