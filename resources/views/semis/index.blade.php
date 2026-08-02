@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between mb-3">
    <h2>Liste des Semis</h2>

    <a href="/semis/create" class="btn btn-primary">
        Ajouter un semi
    </a>
</div>

<table class="table table-bordered table-striped">

<thead class="table-dark">

<tr>

<th>#</th>

<th>Numéro</th>

<th>Nom</th>

<th>Période</th>

<th>Date livraison</th>

<th>Clients</th>

<th>Actions</th>

</tr>

</thead>


<tbody>

@foreach($semis as $semi)

<tr>

<td>
{{ $loop->iteration }}
</td>


<td>
{{ $semi->numero }}
</td>


<td>
{{ $semi->nom }}
</td>


<td>

{{ $semi->periode->nom_mois }}
{{ $semi->periode->annee }}

</td>


<td>

{{ $semi->date_livraison }}

</td>


<td>

<span class="badge bg-primary">

{{ $semi->commandes->count() }}

clients

</span>

</td>


<td>

<a href="/semis/{{ $semi->id }}"
class="btn btn-info btn-sm">

Voir

</a>


<a href="/semis/{{ $semi->id }}/edit"
class="btn btn-warning btn-sm">

Modifier

</a>


<form action="/semis/{{ $semi->id }}"
method="POST"
style="display:inline">

@csrf

@method('DELETE')


<button class="btn btn-danger btn-sm"
onclick="return confirm('Supprimer cette semi ?')">

Supprimer

</button>


</form>


</td>


</tr>

@endforeach


</tbody>

</table>

@endsection