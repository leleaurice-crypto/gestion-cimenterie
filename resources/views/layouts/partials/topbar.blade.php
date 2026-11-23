<header class="app-topbar d-flex align-items-center gap-2 px-3 px-md-4">
    <button class="btn btn-light btn-icon d-lg-none" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
        <i class="bi bi-list fs-5" aria-hidden="true"></i>
    </button>

    {{-- Sélecteur de période : change de mois sans quitter la page --}}
    @if($periodesSelecteur->isNotEmpty())
        <form method="POST" action="{{ route('periodes.choisir') }}" class="periode-switch d-flex align-items-center">
            @csrf
            <input type="hidden" name="redirect" value="{{ match (true) {
                request()->routeIs('commandes.*') => route('commandes.index'),
                request()->routeIs('paiements.*') => route('paiements.index'),
                request()->routeIs('semis.*') => route('semis.index'),
                request()->routeIs('clients.*') => url()->full(),
                default => route('dashboard'),
            } }}">
            <label for="periode-switch" class="visually-hidden">Période de travail</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <select id="periode-switch" name="periode_id" class="form-select form-select-sm" data-auto-submit>
                    @unless($periodeCourante)
                        <option value="" selected disabled>Choisir une période…</option>
                    @endunless
                    @foreach($periodesSelecteur->groupBy('annee') as $annee => $liste)
                        <optgroup label="{{ $annee }}">
                            @foreach($liste as $p)
                                <option value="{{ $p->id }}" @selected($periodeCourante?->id === $p->id)>{{ $p->libelle }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn btn-sm btn-primary ms-1">OK</button></noscript>
        </form>
    @endif

    <div class="ms-auto d-flex align-items-center gap-1 gap-sm-2">
        {{-- Espace Privés (rapport des commissions) : comptes qui voient les commissions, mot de passe confirmé --}}
        @if(voit_commissions())
            @if(commissions_visibles())
                <form method="POST" action="{{ route('commissions.masquer') }}" class="no-print">
                    @csrf
                    <input type="hidden" name="retour" value="{{ url()->full() }}">
                    <button type="submit" class="btn btn-warning btn-sm d-flex align-items-center gap-1" data-no-loading title="Fermer l'espace Privés">
                        <i class="bi bi-lock" aria-hidden="true"></i><span class="d-none d-sm-inline">Fermer Privés</span>
                    </button>
                </form>
            @else
                <a href="{{ route('commissions.afficher', ['retour' => route('commissions.index')]) }}" class="btn btn-light btn-icon no-print"
                   title="Espace Privés (commissions)" aria-label="Espace Privés (commissions)">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                </a>
            @endif
        @endif

        {{-- Notifications --}}
        <div class="dropdown">
            <button class="btn btn-light btn-icon position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Notifications ({{ $notifications->count() }})">
                <i class="bi bi-bell" aria-hidden="true"></i>
                @if($notifications->isNotEmpty())
                    <span class="notif-dot bg-danger text-white">{{ $notifications->count() }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="min-width:290px">
                <div class="px-3 py-2 border-bottom fw-semibold small">Notifications</div>
                @forelse($notifications as $notif)
                    <a class="dropdown-item d-flex gap-2 align-items-start py-2 text-wrap" href="{{ $notif['lien'] }}">
                        <i class="bi {{ $notif['icone'] }} text-{{ $notif['couleur'] }} mt-1" aria-hidden="true"></i>
                        <span class="small">{{ $notif['texte'] }}</span>
                    </a>
                @empty
                    <div class="px-3 py-3 small text-secondary">
                        <i class="bi bi-check2-circle text-success me-1" aria-hidden="true"></i> Rien à signaler.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Profil --}}
        @auth
            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="d-none d-md-inline small fw-semibold text-truncate" style="max-width:140px">{{ auth()->user()->name }}</span>
                    <i class="bi bi-chevron-down small d-none d-md-inline" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="px-3 py-2 small text-secondary border-bottom mb-1">{{ auth()->user()->email }}</li>
                    <li><a class="dropdown-item" href="{{ route('profil.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>Mon profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger" data-no-loading><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Se déconnecter</button>
                        </form>
                    </li>
                </ul>
            </div>
        @endauth
    </div>
</header>
