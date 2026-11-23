@php
    $liensPeriode = [
        ['route' => 'dashboard', 'actif' => 'dashboard', 'icone' => 'bi-speedometer2', 'libelle' => 'Tableau de bord', 'couleur' => '#f59e0b'],
        ['route' => 'commandes.index', 'actif' => 'commandes.*', 'icone' => 'bi-receipt', 'libelle' => 'Commandes', 'couleur' => '#38bdf8'],
        ['route' => 'paiements.index', 'actif' => 'paiements.*', 'icone' => 'bi-cash-coin', 'libelle' => 'Paiements', 'couleur' => '#22c55e'],
        ['route' => 'semis.index', 'actif' => 'semis.*', 'icone' => 'bi-truck', 'libelle' => 'Bordereaux de livraison', 'couleur' => '#fb923c'],
        ['route' => 'rapport.index', 'actif' => 'rapport.*', 'icone' => 'bi-file-earmark-spreadsheet', 'libelle' => 'Rapport mensuel', 'couleur' => '#4ade80'],
    ];

    // Rapport des commissions : seulement pour un compte qui voit les commissions (mot de passe demandé)
    if (voit_commissions()) {
        $liensPeriode[] = ['route' => 'commissions.index', 'actif' => 'commissions.*', 'icone' => 'bi-percent', 'libelle' => 'Privés', 'couleur' => '#facc15', 'verrou' => true];
    }

    $liensReferentiel = [
        ['route' => 'prix-cimenterie.index', 'actif' => 'prix-cimenterie.*', 'icone' => 'bi-tags', 'libelle' => 'Prix cimenterie', 'couleur' => '#fbbf24'],
        ['route' => 'clients.index', 'actif' => 'clients.*', 'icone' => 'bi-people', 'libelle' => 'Clients', 'couleur' => '#a78bfa'],
        ['route' => 'avances.index', 'actif' => 'avances.*', 'icone' => 'bi-piggy-bank', 'libelle' => 'Avances clients', 'couleur' => '#2dd4bf'],
        ['route' => 'periodes.index', 'actif' => 'periodes.*', 'icone' => 'bi-calendar3', 'libelle' => 'Périodes', 'couleur' => '#f472b6'],
    ];

    // Administrateur : gestion des comptes des commerciaux
    if (auth()->user()?->is_admin) {
        $liensReferentiel[] = ['route' => 'comptes.index', 'actif' => 'comptes.*', 'icone' => 'bi-person-badge', 'libelle' => 'Comptes', 'couleur' => '#94a3b8'];
        $liensReferentiel[] = ['route' => 'sauvegardes.index', 'actif' => 'sauvegardes.*', 'icone' => 'bi-archive', 'libelle' => 'Sauvegardes', 'couleur' => '#60a5fa'];
    }
@endphp

<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Navigation principale">
    <div class="offcanvas-header px-3">
        <a href="{{ $periodeCourante ? route('dashboard') : route('accueil') }}" class="app-brand">
            <span class="app-brand__logo"><i class="bi bi-buildings" aria-hidden="true"></i></span>
            <span>Gestion Cimenterie<small>Suivi commercial</small></span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer le menu"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-0 pb-3">
        @if($periodeCourante)
            <div class="sidebar-periode">
                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                <div>
                    <div class="sidebar-periode__label">Période active</div>
                    <strong>{{ $periodeCourante->libelle }}</strong>
                </div>
            </div>
        @endif

        <nav class="nav flex-column">
            <div class="nav-section">Activité du mois</div>

            @foreach($liensPeriode as $lien)
                @if($periodeCourante)
                    <a href="{{ route($lien['route']) }}" style="--nav-color: {{ $lien['couleur'] }}"
                       class="nav-link {{ request()->routeIs($lien['actif']) ? 'active' : '' }}"
                       @if(request()->routeIs($lien['actif'])) aria-current="page" @endif>
                        <span class="nav-icon"><i class="bi {{ $lien['icone'] }}" aria-hidden="true"></i></span> {{ $lien['libelle'] }}
                        @if(! empty($lien['verrou']) && ! commissions_visibles())
                            <i class="bi bi-lock ms-auto small opacity-75" title="Mot de passe demandé" aria-label="Mot de passe demandé"></i>
                        @endif
                    </a>
                @else
                    <span class="nav-link opacity-50" style="--nav-color: {{ $lien['couleur'] }}" aria-disabled="true" title="Choisissez d'abord une période">
                        <span class="nav-icon"><i class="bi {{ $lien['icone'] }}" aria-hidden="true"></i></span> {{ $lien['libelle'] }}
                    </span>
                @endif
            @endforeach

            <div class="nav-section">Référentiel</div>

            @foreach($liensReferentiel as $lien)
                <a href="{{ route($lien['route']) }}" style="--nav-color: {{ $lien['couleur'] }}"
                   class="nav-link {{ request()->routeIs($lien['actif']) ? 'active' : '' }}"
                   @if(request()->routeIs($lien['actif'])) aria-current="page" @endif>
                    <span class="nav-icon"><i class="bi {{ $lien['icone'] }}" aria-hidden="true"></i></span> {{ $lien['libelle'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-auto px-3 pt-4 small sidebar-footer">
            &copy; {{ date('Y') }} Gestion Cimenterie
        </div>
    </div>
</aside>
