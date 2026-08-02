@extends('layouts.app')

@section('content')

<h2>Nouvelle Commande</h2>

<form method="POST" action="/commandes">

    @csrf

    <div class="mb-3">
        <label>Client</label>

        <select name="client_id" class="form-control">

            @foreach($clients as $client)

                <option value="{{ $client->id }}">
                    {{ $client->nom }}
                </option>

            @endforeach

        </select>
    </div>

    <div class="mb-3">
        <label>Semi</label>

        <select name="semi_id" class="form-control">

            @foreach($semis as $semi)

                <option value="{{ $semi->id }}">
                    {{ $semi->numero }}
                </option>

            @endforeach

        </select>
    </div>

    <hr>

<h5>Type de ciment</h5>

<div class="card mb-3">
    <div class="card-body">

        <div class="form-check mb-3">
            <input class="form-check-input"
                   type="checkbox"
                   id="ciment32"
                   name="ciment32">

            <label class="form-check-label" for="ciment32">
                CPJ 32.5
            </label>
        </div>

        <div class="row">

            <div class="col-md-6">
                <label>Quantité 32.5</label>

                <input
                    type="number"
                    class="form-control"
                    name="quantite32"
                    id="quantite32"
                    disabled>
            </div>

            <div class="col-md-6">
                <label>Prix 32.5</label>

                <input
                    type="number"
                    class="form-control"
                    name="prix32"
                    id="prix32"
                    disabled>
            </div>

        </div>

    </div>
</div>

<div class="card mb-3">

    <div class="card-body">

        <div class="form-check mb-3">

            <input
                class="form-check-input"
                type="checkbox"
                id="ciment42"
                name="ciment42">

            <label class="form-check-label" for="ciment42">
                CPJ 42.5
            </label>

        </div>

        <div class="row">

            <div class="col-md-6">

                <label>Quantité 42.5</label>

                <input
                    type="number"
                    class="form-control"
                    name="quantite42"
                    id="quantite42"
                    disabled>

            </div>

            <div class="col-md-6">

                <label>Prix 42.5</label>

                <input
                    type="number"
                    class="form-control"
                    name="prix42"
                    id="prix42"
                    disabled>

            </div>

        </div>

    </div>

</div>

    <div class="mb-3">
        <label>Prix Commission</label>
        <input type="number" name="prix_commission" class="form-control">
    </div>

    <button class="btn btn-success">
        Enregistrer
    </button>

</form>

<script>

document.getElementById('ciment32').addEventListener('change', function () {

    document.getElementById('quantite32').disabled = !this.checked;
    document.getElementById('prix32').disabled = !this.checked;

});

document.getElementById('ciment42').addEventListener('change', function () {

    document.getElementById('quantite42').disabled = !this.checked;
    document.getElementById('prix42').disabled = !this.checked;

});

</script>

@endsection