@extends('layouts.app')

@section('content')

<h2>Modifier Client</h2>


<form method="POST" action="/clients/{{ $client->id }}">

@csrf

@method('PUT')


<div class="mb-3">

<label>Nom du client</label>

<input 
type="text"
name="nom"
class="form-control"
value="{{ $client->nom }}"
>

</div>


<div class="mb-3">

<label>Numéro téléphone</label>

<input 
type="text"
name="numero"
class="form-control"
value="{{ $client->numero }}"
>

</div>

<div class="mb-3">

<label>Quartier</label>

<input 
type="text"
name="quartier"
class="form-control"
value="{{ $client->quartier }}"
>

</div>


<button class="btn btn-success">
Modifier
</button>


</form>


@endsection