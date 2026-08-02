@extends('layouts.app')

@section('content')

<div class="container">

<h2>Modifier une Semi</h2>


<form method="POST" action="/semis/{{ $semi->id }}">

@csrf

@method('PUT')


<div class="mb-3">

<label>Numéro Semi</label>

<input 
type="text"
name="numero"
class="form-control"
value="{{ $semi->numero }}"
>

</div>


<div class="mb-3">

<label>Nom Semi</label>

<input 
type="text"
name="nom"
class="form-control"
value="{{ $semi->nom }}"
>

</div>


<button class="btn btn-success">
Enregistrer
</button>


</form>

</div>

@endsection