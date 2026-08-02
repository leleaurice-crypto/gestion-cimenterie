@extends('layouts.app')

@section('content')


<div class="container">


<div class="card shadow">


<div class="card-header bg-primary text-white">

<h4>
Semi : {{ $semi->numero }}
</h4>

</div>


<div class="card-body">


<h5>
Clients servis
</h5>


<table class="table table-bordered">


<thead class="table-dark">

<tr>

<th>N°</th>

<th>Client</th>

<th>Type ciment</th>

<th>Quantité 32.5</th>

<th>Quantité 42.5</th>

<th>Montant</th>

</tr>

</thead>


<tbody>


@foreach($semi->commandes as $commande)


<tr>

<td>
{{ $loop->iteration }}
</td>


<td>
{{ $commande->client->nom }}
</td>


<td>

@if($commande->ciment32 && $commande->ciment42)

<span class="badge bg-info">
32.5 + 42.5
</span>


@elseif($commande->ciment32)

<span class="badge bg-primary">
32.5
</span>


@elseif($commande->ciment42)

<span class="badge bg-warning text-dark">
42.5
</span>

@endif

</td>


<td>
{{ $commande->quantite32 ?? 0 }}
</td>


<td>
{{ $commande->quantite42 ?? 0 }}
</td>


<td>

{{ number_format($commande->montant_total,0,',',' ') }}
FCFA

</td>


</tr>


@endforeach


</tbody>


</table>


</div>


</div>


</div>


@endsection