@extends('layouts.app')

@section('content')

<div class="container">

<h2>Modifier la commande</h2>


<form method="POST" action="/commandes/{{ $commande->id }}">

@csrf

@method('PUT')


<div class="mb-3">

<label>Client</label>

<select name="client_id" class="form-control">


@foreach($clients as $client)

<option value="{{ $client->id }}"
@if($commande->client_id == $client->id)
selected
@endif
>

{{ $client->nom }}

</option>

@endforeach


</select>

</div>



<div class="mb-3">

<label>Semi</label>

<select name="semi_id" class="form-control">


@foreach($semis as $semi)

<option value="{{ $semi->id }}"
@if($commande->semi_id == $semi->id)
selected
@endif
>

{{ $semi->numero }}

</option>

@endforeach


</select>

</div>




<hr>

<h5>Type de ciment</h5>


<!-- Ciment 32.5 -->

<div class="card p-3 mb-3">


<div class="form-check">

<input 
class="form-check-input"
type="checkbox"
name="ciment32"
value="1"

@if($commande->ciment32)
checked
@endif

>

<label class="form-check-label">

Ciment 32.5

</label>

</div>



<div class="row">


<div class="col-md-6">

<label>Quantité 32.5</label>

<input 
type="number"
name="quantite32"
class="form-control"

value="{{ $commande->quantite32 }}"

>

</div>



<div class="col-md-6">

<label>Prix 32.5</label>

<input 
type="number"
name="prix32"
class="form-control"

value="{{ $commande->prix32 }}"

>

</div>


</div>


</div>




<!-- Ciment 42.5 -->


<div class="card p-3 mb-3">


<div class="form-check">


<input 
class="form-check-input"
type="checkbox"
name="ciment42"
value="1"

@if($commande->ciment42)
checked
@endif

>


<label class="form-check-label">

Ciment 42.5

</label>


</div>



<div class="row">


<div class="col-md-6">

<label>Quantité 42.5</label>

<input 
type="number"
name="quantite42"
class="form-control"

value="{{ $commande->quantite42 }}"

>

</div>



<div class="col-md-6">

<label>Prix 42.5</label>

<input 
type="number"
name="prix42"
class="form-control"

value="{{ $commande->prix42 }}"

>

</div>


</div>


</div>




<div class="mb-3">

<label>Prix commission par sac</label>

<input 
type="number"
name="prix_commission"
class="form-control"

value="{{ $commande->prix_commission }}"

>

</div>




<button class="btn btn-success">

💾 Modifier

</button>


<a href="/commandes" class="btn btn-secondary">

Annuler

</a>


</form>


</div>


@endsection