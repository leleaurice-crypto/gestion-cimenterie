@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')

@php
    $tauxEncaissement = $chiffreAffaire > 0 ? (int) round($montantPaye / $chiffreAffaire * 100) : 0;
    $colFinance = commissions_affichees() ? 'col-xl-3' : 'col-xl-4';
    $tauxCommission = $commissionTotale > 0 ? (int) round($commissionPrelevee / $commissionTotale * 100) : 0;
    $pct = fn ($n) => $nombreCommandes > 0 ? round($n / $nombreCommandes * 100, 1) : 0;
@endphp

<x-page-header titre="Tableau de bord" :sous-titre="'Situation commerciale de '.$periode->libelle">
    @unless($moisCloture)
        <x-slot:actions>
            <a href="{{ route('semis.create') }}" class="btn btn-light"><i class="bi bi-truck me-1" aria-hidden="true"></i> Nouveau semi</a>
            <a href="{{ route('commandes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle commande</a>
        </x-slot:actions>
    @endunless
</x-page-header>

{{-- Clôture du mois : automatique quand le mois est terminé, tout encaissé et toutes les commissions prélevées --}}
@if($bilanCloture['commandes'] > 0)
    @php
        $criteres = [
            ['ok' => $bilanCloture['termine'], 'texte' => $bilanCloture['termine'] ? 'Mois terminé' : 'Mois en cours'],
            ['ok' => $bilanCloture['recouvrement'] >= 100 && $bilanCloture['encaisse'] >= $bilanCloture['chiffre_affaires'],
             'texte' => 'Encaissé : '.$bilanCloture['recouvrement'].' % du chiffre d\'affaires'],
        ];
        if (commissions_affichees()) {
            $criteres[] = ['ok' => $bilanCloture['prelevee'] >= $bilanCloture['commission'], 'texte' => 'Commissions prélevées : '.$bilanCloture['taux_commission'].' %'];
        }
    @endphp
    <div class="card mb-4 no-print">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="fw-semibold">
                <i class="bi {{ $moisCloture ? 'bi-lock-fill' : 'bi-unlock' }} me-1" aria-hidden="true"></i>
                @if($moisCloture)
                    Mois clôturé
                @elseif($cloture?->statut === \App\Models\Cloture::ROUVERTE)
                    Mois rouvert le {{ $cloture->rouverte_le?->format('d/m/Y') }}
                @else
                    Clôture automatique
                @endif
            </div>
            @foreach($criteres as $critere)
                <span class="small {{ $critere['ok'] ? 'text-success' : 'text-secondary' }}">
                    <i class="bi {{ $critere['ok'] ? 'bi-check-circle-fill' : 'bi-circle' }}" aria-hidden="true"></i> {{ $critere['texte'] }}
                </span>
            @endforeach

            <div class="ms-auto">
                @if($moisCloture && auth()->user()->is_admin)
                    <form method="POST" action="{{ route('periodes.rouvrir', $periode) }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <label for="password-rouvrir" class="visually-hidden">Mot de passe</label>
                        <input type="password" id="password-rouvrir" name="password" class="form-control form-control-sm @error('password') is-invalid @enderror"
                               placeholder="Mot de passe" autocomplete="current-password" required style="max-width:12rem">
                        <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap"><i class="bi bi-unlock me-1" aria-hidden="true"></i> Rouvrir le mois</button>
                    </form>
                    @error('password')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                @elseif($cloture?->statut === \App\Models\Cloture::ROUVERTE)
                    <form method="POST" action="{{ route('periodes.cloturer', $periode) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary" @disabled(! $bilanCloture['conditions_remplies'])>
                            <i class="bi bi-lock me-1" aria-hidden="true"></i> Clôturer de nouveau
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif

@if($nombreSemis === 0 && $nombreCommandes === 0)
    <div class="card">
        <x-empty-state icone="bi-truck" titre="Aucune activité sur {{ $periode->libelle }}">
            Commencez par enregistrer un semi (camion), puis les commandes des clients servis.
            <x-slot:action>
                <a href="{{ route('semis.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Ajouter un semi</a>
            </x-slot:action>
        </x-empty-state>
    </div>
@else

{{-- Finances --}}
<h2 class="visually-hidden">Indicateurs financiers</h2>
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 {{ $colFinance }}">
        <x-stat-card libelle="Chiffre d'affaires" :valeur="format_fcfa($chiffreAffaire)" icone="bi-graph-up-arrow" couleur="primary"
                     :aide="format_nombre($nombreCommandes).' commande(s)'" />
    </div>
    <div class="col-12 col-sm-6 {{ $colFinance }}">
        <x-stat-card libelle="Montant encaissé" :valeur="format_fcfa($montantPaye)" icone="bi-cash-stack" couleur="success"
                     :aide="$tauxEncaissement.' % du chiffre d\'affaires'" :progression="$tauxEncaissement" />
    </div>
    <div class="col-12 {{ commissions_affichees() ? "col-sm-6" : "" }} {{ $colFinance }}">
        <x-stat-card libelle="Reste à payer" :valeur="format_fcfa($resteAPayer)" icone="bi-hourglass-split" couleur="danger"
                     :aide="($partielles + $impayees).' commande(s) non soldée(s)'" />
    </div>
    @commissions
    <div class="col-12 col-sm-6 col-xl-3 no-print">
        <x-stat-card libelle="Montant banque" :valeur="format_fcfa($montantBanque)" icone="bi-bank" couleur="info"
                     aide="Montant total − commissions" />
    </div>
    @endcommissions
</div>

{{-- Commissions (comptes qui les voient) & activité --}}
<div class="row g-3 mb-4">
    @commissions
    <div class="col-12 col-lg-6 no-print">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-percent text-warning" aria-hidden="true"></i> Commissions</h2></div>
            <div class="card-body">
                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="small text-secondary">Totale</div>
                        <div class="fw-bold"><x-money :montant="$commissionTotale" /></div>
                    </div>
                    <div class="col-4">
                        <div class="small text-secondary">Prélevée</div>
                        <div class="fw-bold text-success"><x-money :montant="$commissionPrelevee" /></div>
                    </div>
                    <div class="col-4">
                        <div class="small text-secondary">Restante</div>
                        <div class="fw-bold text-warning"><x-money :montant="$resteCommission" /></div>
                    </div>
                </div>
                <div class="progress mt-3" style="height:8px" role="progressbar" aria-label="Commission prélevée" aria-valuenow="{{ $tauxCommission }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-warning" style="width: {{ $tauxCommission }}%"></div>
                </div>
                <div class="small text-secondary mt-1">{{ $tauxCommission }} % de la commission déjà prélevée</div>
            </div>
        </div>
    </div>
    @endcommissions
    <div class="col-12 {{ commissions_affichees() ? "col-lg-6" : "" }}">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-box-seam text-primary" aria-hidden="true"></i> Activité du mois</h2></div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6 col-sm-3">
                        <div class="fs-4 fw-bold">{{ $nombreSemis }}</div><div class="small text-secondary">Semis</div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="fs-4 fw-bold">{{ $nombreCommandes }}</div><div class="small text-secondary">Commandes</div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="fs-4 fw-bold">{{ $nombreClients }}</div><div class="small text-secondary">Clients servis</div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="fs-4 fw-bold">{{ format_nombre($quantiteCiment) }}</div><div class="small text-secondary">Sacs vendus</div>
                    </div>
                </div>
                <div class="d-flex justify-content-center gap-3 mt-3 small">
                    <span><span class="badge-ciment ciment-32">32.5</span> {{ format_nombre($sacs32) }} sacs</span>
                    <span><span class="badge-ciment ciment-42">42.5</span> {{ format_nombre($sacs42) }} sacs</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- Graphique encaissement par semi --}}
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-bar-chart text-primary" aria-hidden="true"></i> Encaissement par semi</h2>
            </div>
            <div class="card-body">
                @if($graphiqueSemis->isNotEmpty())
                    <div class="chart-box">
                        <canvas data-chart='@json($graphiqueSemis)' role="img"
                                aria-label="Montant encaissé et reste à payer pour chaque semi de la période"></canvas>
                    </div>
                @else
                    <x-empty-state icone="bi-bar-chart" titre="Pas encore de données" class="py-4">
                        Le graphique apparaîtra dès qu'une commande sera enregistrée.
                    </x-empty-state>
                @endif
            </div>
        </div>
    </div>

    {{-- Statuts & livraisons --}}
    <div class="col-12 col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-pie-chart text-primary" aria-hidden="true"></i> Statut des paiements</h2></div>
            <div class="card-body">
                <div class="stacked-bar mb-3" role="img" aria-label="{{ $payees }} payées, {{ $partielles }} partielles, {{ $impayees }} impayées">
                    <div class="bg-success" style="width: {{ $pct($payees) }}%"></div>
                    <div class="bg-warning" style="width: {{ $pct($partielles) }}%"></div>
                    <div class="bg-danger" style="width: {{ $pct($impayees) }}%"></div>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-1">
                        <a href="{{ route('commandes.index', ['statut' => 'payee']) }}" class="text-body"><span class="legend-dot bg-success"></span>Payées</a><strong>{{ $payees }}</strong>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <a href="{{ route('commandes.index', ['statut' => 'partielle']) }}" class="text-body"><span class="legend-dot bg-warning"></span>Partielles</a><strong>{{ $partielles }}</strong>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <a href="{{ route('commandes.index', ['statut' => 'impayee']) }}" class="text-body"><span class="legend-dot bg-danger"></span>Impayées</a><strong>{{ $impayees }}</strong>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-truck text-primary" aria-hidden="true"></i> Livraisons</h2></div>
            <div class="card-body">
                <div class="row text-center g-2 mb-2">
                    <div class="col-4"><div class="fw-bold fs-5 text-success">{{ $livraisons['livree'] ?? 0 }}</div><div class="small text-secondary">Livrés</div></div>
                    <div class="col-4"><div class="fw-bold fs-5 text-info">{{ $livraisons['a_venir'] ?? 0 }}</div><div class="small text-secondary">À venir</div></div>
                    <div class="col-4"><div class="fw-bold fs-5 text-secondary">{{ $livraisons['sans_date'] ?? 0 }}</div><div class="small text-secondary">Sans date</div></div>
                </div>
                @if($prochainesLivraisons->isNotEmpty())
                    <div class="small fw-semibold mt-3 mb-1">Prochaines livraisons</div>
                    <ul class="list-unstyled small mb-0">
                        @foreach($prochainesLivraisons as $semi)
                            <li class="d-flex justify-content-between py-1 border-top">
                                <a href="{{ route('semis.show', $semi) }}">{{ $semi->numero }}</a>
                                <span class="text-secondary">{{ $semi->date_livraison->translatedFormat('d M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Clients avec impayés --}}
    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-exclamation-circle text-danger" aria-hidden="true"></i> Clients avec impayés</h2></div>
            @if($clientsImpayes->isNotEmpty())
                <ul class="list-group list-group-flush">
                    @foreach($clientsImpayes as $ligne)
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div style="min-width:0">
                                <a href="{{ route('clients.show', $ligne['client']) }}" class="fw-semibold text-truncate d-block">{{ $ligne['client']->nom }}</a>
                                <div class="small text-secondary">{{ $ligne['commandes'] }} commande(s) · {{ $ligne['client']->telephone }}</div>
                            </div>
                            <x-money :montant="$ligne['reste']" class="fw-semibold text-danger" />
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icone="bi-emoji-smile" titre="Aucun impayé" class="py-4">Tous les clients de la période sont à jour.</x-empty-state>
            @endif
        </div>
    </div>

    {{-- Commandes récentes --}}
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-receipt text-primary" aria-hidden="true"></i> Commandes récentes</h2>
                <a href="{{ route('commandes.index') }}" class="small">Tout voir</a>
            </div>
            @if($commandesRecentes->isNotEmpty())
                <ul class="list-group list-group-flush">
                    @foreach($commandesRecentes as $commande)
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div style="min-width:0">
                                <a href="{{ route('commandes.show', $commande) }}" class="fw-semibold text-truncate d-block">{{ $commande->client->nom }}</a>
                                <div class="small text-secondary">Semi {{ $commande->semi->numero }} · <x-money :montant="$commande->montant_total" /></div>
                            </div>
                            <x-statut-badge :statut="$commande->statut" />
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icone="bi-receipt" titre="Aucune commande" class="py-4" />
            @endif
        </div>
    </div>

    {{-- Paiements récents --}}
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-cash-coin text-success" aria-hidden="true"></i> Paiements récents</h2>
                <a href="{{ route('paiements.index') }}" class="small">Tout voir</a>
            </div>
            @if($paiementsRecents->isNotEmpty())
                <ul class="list-group list-group-flush">
                    @foreach($paiementsRecents as $paiement)
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div style="min-width:0">
                                <a href="{{ route('commandes.show', $paiement->commande_id) }}" class="fw-semibold text-truncate d-block">{{ $paiement->commande->client->nom }}</a>
                                <div class="small text-secondary">{{ $paiement->date_paiement->format('d/m/Y') }}</div>
                            </div>
                            <x-money :montant="$paiement->montant_paye" class="fw-semibold text-success" />
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icone="bi-cash-coin" titre="Aucun paiement" class="py-4" />
            @endif
        </div>
    </div>
</div>

@endif

@endsection
