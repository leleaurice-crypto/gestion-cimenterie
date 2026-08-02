@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between mb-3">
    <h2>Liste des Clients</h2>

    <a href="/clients/create" class="btn btn-primary">
        Ajouter un client
    </a>
</div>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Nom</th>
            <th>Téléphone</th>
            <th>Quartier</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>

    @forelse($clients as $client)

        <tr>
            <td>{{ $client->nom }}</td>
            <td>{{ $client->telephone }}</td>
            <td>{{ $client->quartier }}</td>
            <td>
                <a href="/clients/{{ $client->id }}/edit"
                class="btn btn-warning btn-sm">

                ✏ Modifier

                </a>


                <form action="/clients/{{ $client->id }}"
                method="POST"
                style="display:inline">

                @csrf

                @method('DELETE')


                <button 
                class="btn btn-danger btn-sm"
                onclick="return confirm('Supprimer ce client ?')">

                🗑 Supprimer

                </button>


                </form>
            </td>
        </tr>

    @empty

        <tr>
            <td colspan="3">Aucun client enregistré</td>
        </tr>

    @endforelse

    </tbody>
</table>

@endsection