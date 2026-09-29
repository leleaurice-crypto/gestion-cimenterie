@extends('layouts.app')

@section('title', 'Afficher les commissions')

@section('content')

<x-page-header titre="Afficher les commissions"
               sous-titre="Les commissions sont masquées. Confirmez votre mot de passe pour les consulter." />

<div class="row">
    <div class="col-12 col-md-8 col-lg-6 col-xl-5">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex gap-3 mb-4">
                    <div class="stat-card__icon icon-soft-warning" aria-hidden="true"><i class="bi bi-shield-lock"></i></div>
                    <p class="small text-secondary mb-0">
                        Elles resteront visibles {{ \App\Http\Controllers\CommissionController::DUREE_MINUTES }} minutes,
                        puis seront de nouveau masquées. Elles n'apparaissent jamais sur les documents imprimés.
                    </p>
                </div>

                <form method="POST" action="{{ route('commissions.deverrouiller') }}" novalidate>
                    @csrf
                    <input type="hidden" name="retour" value="{{ $retour }}">

                    <x-form.input name="password" type="password" label="Mot de passe" required autofocus autocomplete="current-password" />

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-unlock me-1" aria-hidden="true"></i> Afficher les commissions
                        </button>
                        <a href="{{ $retour }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
