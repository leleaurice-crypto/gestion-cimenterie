<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('titre')@yield('titre') · @endif Gestion Cimenterie</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body { background: #f4f6f9; }
        .navbar-brand { font-weight: 700; letter-spacing: .02em; }
        .barre-periode { background: #2b3035; color: #fff; }
        .barre-periode a { color: #fff; }
        .navbar .nav-link { white-space: nowrap; }
        .kpi { border: 0; border-left: 4px solid var(--kpi, #0d6efd); }
        .kpi .kpi-label { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
        .kpi .kpi-valeur { font-size: 1.35rem; font-weight: 700; white-space: nowrap; }
        .kpi .kpi-detail { font-size: .8rem; color: #6c757d; }
        .table td, .table th { vertical-align: middle; }
        .montant { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .apercu { background: #f8f9fa; border: 1px dashed #adb5bd; border-radius: .5rem; }
    </style>
</head>
<body>

@php
    $pagesPeriode = ['dashboard', 'semis.index', 'commandes.index', 'paiements.index'];
    $retour = in_array(Route::currentRouteName(), $pagesPeriode, true) ? Route::currentRouteName() : 'dashboard';
@endphp

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="{{ route('accueil') }}">
            <i class="bi bi-buildings"></i> Gestion Cimenterie
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                @if($periodeActive)
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('semis.*')) active @endif" href="{{ route('semis.index') }}">
                            <i class="bi bi-truck"></i> Semis
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('commandes.*')) active @endif" href="{{ route('commandes.index') }}">
                            <i class="bi bi-box-seam"></i> Commandes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('paiements.*')) active @endif" href="{{ route('paiements.index') }}">
                            <i class="bi bi-cash-coin"></i> Paiements
                        </a>
                    </li>
                @endif
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('clients.*')) active @endif" href="{{ route('clients.index') }}">
                        <i class="bi bi-people"></i> Clients
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('accueil')) active @endif" href="{{ route('accueil') }}">
                        <i class="bi bi-calendar-range"></i> Périodes
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

@if($periodeActive)
    {{-- Période de travail : toujours visible, on passe d'un mois à l'autre sans quitter la page --}}
    <div class="barre-periode border-top border-secondary">
        <div class="container d-flex align-items-center gap-2 py-1">
            <span class="small text-white-50 d-none d-sm-inline">Période de travail :</span>
            <a href="{{ route('periodes.naviguer', [$periodeActive, 'precedente', 'retour' => $retour]) }}"
               class="btn btn-sm btn-outline-light border-0" title="Mois précédent">
                <i class="bi bi-chevron-left"></i>
            </a>
            <a href="{{ route('accueil') }}" class="fw-semibold text-decoration-none text-nowrap" title="Choisir un autre mois">
                <i class="bi bi-calendar3"></i> {{ $periodeActive->libelle }}
            </a>
            <a href="{{ route('periodes.naviguer', [$periodeActive, 'suivante', 'retour' => $retour]) }}"
               class="btn btn-sm btn-outline-light border-0" title="Mois suivant">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
@endif

<main class="container py-4">

    @foreach(['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $cle => $couleur)
        @if(session($cle))
            <div class="alert alert-{{ $couleur }} alert-dismissible fade show shadow-sm">
                {{ session($cle) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="alert alert-danger shadow-sm">
            <strong><i class="bi bi-exclamation-triangle"></i> Veuillez corriger les erreurs suivantes :</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $erreur)
                    <li>{{ $erreur }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
