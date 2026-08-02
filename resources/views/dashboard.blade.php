@extends('layouts.app')

@section('content')

<div class="container">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="fw-bold">
                Tableau de bord
            </h2>

            <p class="text-muted">
                Période active
            </p>
        </div>

        <a href="/" class="btn btn-outline-primary">
            Changer de mois
        </a>

    </div>


    <div class="row">


        <div class="col-md-3 mb-3">
            <div class="card shadow text-center">
                <div class="card-body">

                    <h6 class="text-muted">
                        🚛 Semis
                    </h6>

                    <h2>
                        {{ $nombreSemis }}
                    </h2>

                </div>
            </div>
        </div>



        <div class="col-md-3 mb-3">

            <div class="card shadow text-center">

                <div class="card-body">

                    <h6 class="text-muted">
                        📦 Commandes
                    </h6>

                    <h2>
                        {{ $nombreCommandes }}
                    </h2>

                </div>

            </div>

        </div>



        <div class="col-md-3 mb-3">

            <div class="card shadow text-center">

                <div class="card-body">

                    <h6 class="text-muted">
                        💰 Chiffre d'affaires
                    </h6>

                    <h5>
                        {{ number_format($chiffreAffaire,0,',',' ') }}
                        FCFA
                    </h5>

                </div>

            </div>

        </div>



        <div class="col-md-3 mb-3">

            <div class="card shadow text-center">

                <div class="card-body">

                    <h6 class="text-muted">
                        ⏳ Reste à payer
                    </h6>

                    <h5>
                        {{ number_format($resteAPayer,0,',',' ') }}
                        FCFA
                    </h5>

                </div>

            </div>

        </div>


    </div>



    <div class="row mt-3">


        <div class="col-md-4">

            <div class="card bg-success text-white shadow">

                <div class="card-body">

                    <h6>
                        💵 Montant encaissé
                    </h6>

                    <h4>

                    {{ number_format($montantPaye,0,',',' ') }}
                    FCFA

                    </h4>

                </div>

            </div>

        </div>



        <div class="col-md-4">

            <div class="card bg-warning shadow">

                <div class="card-body">

                    <h6>
                        📈 Commission totale
                    </h6>

                    <h4>

                    {{ number_format($commissionTotale,0,',',' ') }}
                    FCFA

                    </h4>

                </div>

            </div>

        </div>



        <div class="col-md-4">

            <div class="card bg-dark text-white shadow">

                <div class="card-body">

                    <h6>
                        🏦 Montant banque
                    </h6>

                    <h4>

                    {{ number_format($montantBanque,0,',',' ') }}
                    FCFA

                    </h4>

                </div>

            </div>

        </div>


    </div>



    <hr class="my-5">


    <div class="row">

        <div class="col-md-4">

            <a href="/semis" class="btn btn-primary w-100 p-3">
                🚛 Gestion des semis
            </a>

        </div>


        <div class="col-md-4">

            <a href="/commandes" class="btn btn-success w-100 p-3">
                📦 Gestion des commandes
            </a>

        </div>


        <div class="col-md-4">

            <a href="/paiements" class="btn btn-dark w-100 p-3">
                💳 Gestion des paiements
            </a>

        </div>


    </div>


</div>


@endsection