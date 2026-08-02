@extends('layouts.app')

@section('content')

<div class="container-fluid">

    <div class="card shadow">

        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">

            <h4 class="mb-0">
                📦 Gestion des Commandes
            </h4>

            <a href="/commandes/create" class="btn btn-light">
                + Nouvelle commande
            </a>

        </div>


        <div class="card-body">


            <div class="table-responsive">

                <table class="table table-hover table-bordered align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>N°</th>
                            <th>Client</th>
                            <th>Semi</th>
                            <th>Type ciment</th>
                            <th>Montant total</th>
                            <th>Payé</th>
                            <th>Reste</th>
                            <th>Commission</th>
                            <th>Reste Comm.</th>
                            <th>Banque</th>
                            <th>Statut</th>
                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>


                    @foreach($commandes as $commande)


                    <tr>


                        <td>
                            <span class="badge bg-secondary">
                                {{ $loop->iteration }}
                            </span>
                        </td>


                        <td>
                            <strong>
                                {{ $commande->client->nom }}
                            </strong>
                        </td>


                        <td>
                            {{ $commande->semi->numero }}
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
                            <strong>
                            {{ number_format($commande->montant_total,0,',',' ') }}
                            </strong>
                            FCFA
                        </td>



                        <td class="text-success">

                            {{ number_format($commande->total_paye,0,',',' ') }}
                            FCFA

                        </td>



                        <td class="text-danger">

                            {{ number_format($commande->reste_a_payer,0,',',' ') }}
                            FCFA

                        </td>



                        <td>

                            {{ number_format($commande->commission_totale,0,',',' ') }}
                            FCFA

                        </td>




                        <td>

                            {{ number_format($commande->reste_commission,0,',',' ') }}
                            FCFA

                        </td>



                        <td>

                            @php

                            $banque = $commande->total_paye 
                            - $commande->commission_prelevee;

                            @endphp


                            <strong>
                            {{ number_format($banque,0,',',' ') }}
                            FCFA
                            </strong>

                        </td>




                        <td>


                            @if($commande->reste_a_payer <= 0)

                                <span class="badge bg-success">
                                    ✔ Payé
                                </span>


                            @elseif($commande->total_paye > 0)


                                <span class="badge bg-warning text-dark">
                                    ⚠ Partiel
                                </span>


                            @else


                                <span class="badge bg-danger">
                                    ✖ Impayé
                                </span>


                            @endif


                        </td>



                        <td>

<a href="/commandes/{{ $commande->id }}/edit"
class="btn btn-warning btn-sm">

✏ Modifier

</a>


<a href="/commandes/{{ $commande->id }}"
class="btn btn-info btn-sm">

👁 Voir

</a>



<a href="/paiements/create/{{ $commande->id }}"
class="btn btn-success btn-sm">

💰 Paiement

</a>



<form action="/commandes/{{ $commande->id }}"
method="POST"
style="display:inline">


@csrf

@method('DELETE')


<button 
class="btn btn-danger btn-sm"
onclick="return confirm('Supprimer cette commande ?')">

🗑

</button>


</form>


</td>


                    </tr>


                    @endforeach


                    </tbody>


                </table>


            </div>


        </div>

    </div>

</div>
<div class="row mb-4">


<div class="col-md-3">

<div class="card shadow text-center">

<div class="card-body">

<h6>Total commandes</h6>

<h3 class="text-primary">
{{ $totalCommandes }}
</h3>

</div>

</div>

</div>



<div class="col-md-3">

<div class="card shadow text-center">

<div class="card-body">

<h6>Total ventes</h6>

<h5 class="text-success">

{{ number_format($totalVentes,0,',',' ') }}

FCFA

</h5>

</div>

</div>

</div>



<div class="col-md-3">

<div class="card shadow text-center">

<div class="card-body">

<h6>Total encaissé</h6>

<h5 class="text-info">

{{ number_format($totalPaye,0,',',' ') }}

FCFA

</h5>

</div>

</div>

</div>



<div class="col-md-3">

<div class="card shadow text-center">

<div class="card-body">

<h6>À récupérer</h6>

<h5 class="text-danger">

{{ number_format($resteGlobal,0,',',' ') }}

FCFA

</h5>

</div>

</div>

</div>


</div>


@endsection