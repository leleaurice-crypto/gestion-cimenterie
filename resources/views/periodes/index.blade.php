@extends('layouts.app')

@section('content')

<div class="container">

<h2 class="mb-4">
Choisir une période de travail
</h2>


<div class="row">


@foreach($periodes as $periode)

<div class="col-md-3 mb-3">


<a href="{{ route('periode.choisir',$periode->id) }}"
class="text-decoration-none">


<div class="card shadow text-center">

<div class="card-body">

<h4>
{{ $periode->nom_mois }}
</h4>

<p>
{{ $periode->annee }}
</p>


</div>

</div>


</a>


</div>


@endforeach


</div>

</div>

@endsection