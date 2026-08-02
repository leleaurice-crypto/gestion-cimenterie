@extends('layouts.app')

@section('content')

<h2>Détails de la commande</h2>

<div class="card mb-3">

    <div class="card-header">
        Informations générales
    </div>

    <div class="card-body">

        <p><strong>Client :</strong> {{ $commande->client->nom }}</p>

        <p><strong>Téléphone :</strong> {{ $commande->client->telephone }}</p>

        <p><strong>Quartier :</strong> {{ $commande->client->quartier }}</p>

        <p><strong>Semi :</strong> {{ $commande->semi->numero }}</p>

        <p><strong>Quantité :</strong> {{ $commande->quantite }} sacs</p>

    </div>

</div>

<div class="card mb-3">

    <div class="card-header">
        Situation financière
    </div>

    <div class="card-body">

        <p><strong>Montant total :</strong>
            {{ number_format($commande->montant_total,0,',',' ') }} FCFA
        </p>

        <p><strong>Montant payé :</strong>
            {{ number_format($commande->total_paye,0,',',' ') }} FCFA
        </p>

        <p><strong>Reste à payer :</strong>
            {{ number_format($commande->reste_a_payer,0,',',' ') }} FCFA
        </p>

        <hr>

        <p><strong>Commission totale :</strong>
            {{ number_format($commande->commission_totale,0,',',' ') }} FCFA
        </p>

        <p><strong>Commission prélevée :</strong>
            {{ number_format($commande->commission_prelevee,0,',',' ') }} FCFA
        </p>

        <p><strong>Reste commission :</strong>
            {{ number_format($commande->reste_commission,0,',',' ') }} FCFA
        </p>

    </div>

</div>

<div class="card">

    <div class="card-header">
        Historique des paiements
    </div>

    <div class="card-body">

        <table class="table table-bordered">

            <thead>

                <tr>

                    <th>Date</th>

                    <th>Montant payé</th>

                    <th>Commission</th>

                    <th>Observation</th>

                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

            @forelse($commande->paiements as $paiement)

                <tr>

                    <td>{{ $paiement->date_paiement }}</td>

                    <td>{{ number_format($paiement->montant_paye,0,',',' ') }}</td>

                    <td>{{ number_format($paiement->commission_prelevee,0,',',' ') }}</td>

                    <td>{{ $paiement->observation }}</td>

                    <td>

<a href="/paiements/{{ $paiement->id }}/edit"
class="btn btn-warning btn-sm">

✏

</a>

<form
action="/paiements/{{ $paiement->id }}"
method="POST"
style="display:inline">

@csrf
@method('DELETE')

<button
class="btn btn-danger btn-sm"
onclick="return confirm('Supprimer ce paiement ?')">

🗑

</button>

</form>

</td>

                </tr>

            @empty

                <tr>

                    <td colspan="4">
                        Aucun paiement enregistré.
                    </td>

                </tr>

            @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection