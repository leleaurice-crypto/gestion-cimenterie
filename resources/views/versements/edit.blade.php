@extends('layouts.app')

@section('title', 'Modifier un versement')

@section('content')

<x-page-header titre="Modifier le BV n° {{ $versement->numero_bv }}" :sous-titre="'Bordereau '.$versement->semi->numero.' · '.$versement->semi->periode->libelle"
               :fil="['Semis' => route('semis.index'), $versement->semi->numero => route('semis.show', $versement->semi), 'Modifier le BV' => null]" />

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-body">
                <x-form.errors />

                @if($versement->paiement)
                    <div class="alert alert-light border small d-flex gap-2">
                        <i class="bi bi-link-45deg" aria-hidden="true"></i>
                        <span>Saisi avec le paiement de <strong>{{ $versement->paiement->commande->client->nom }}</strong>
                            (<a href="{{ route('commandes.show', $versement->paiement->commande_id) }}">commande n° {{ $versement->paiement->commande_id }}</a>).</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('versements.update', $versement) }}" novalidate>
                    @csrf
                    @method('PUT')

                    @include('versements._champs')

                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i> Enregistrer les modifications</button>
                        <a href="{{ route('semis.show', $versement->semi) }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
