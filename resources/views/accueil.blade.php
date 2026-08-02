@extends('layouts.app')

@section('content')

<div class="container">

    <div class="text-center mb-5">

        <h1 class="fw-bold">
            Gestion Cimenterie
        </h1>

        <p class="text-muted">
            Sélectionnez une période de travail
        </p>

    </div>

    @foreach($periodes as $annee => $mois)

        <div class="card shadow mb-5">

            <div class="card-header bg-primary text-white">

                <h3 class="mb-0">
                    {{ $annee }}
                </h3>

            </div>

            <div class="card-body">

                <div class="row">

                    @foreach($mois as $periode)

                        <div class="col-md-3 mb-3">

                            <form method="POST"
                                  action="{{ route('periode.choisir') }}">

                                @csrf

                                <input
                                    type="hidden"
                                    name="periode_id"
                                    value="{{ $periode->id }}">

                                <button
                                    class="btn btn-outline-primary w-100 p-4">

                                    <h5>
                                        {{ $periode->nom_mois }}
                                    </h5>

                                </button>

                            </form>

                        </div>

                    @endforeach

                </div>

            </div>

        </div>

    @endforeach

</div>

@endsection