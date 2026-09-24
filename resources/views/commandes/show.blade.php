@extends('layouts.app')

@section('titre', 'Commande de '.$commande->client->nom)

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="{{ route('semis.show', $commande->semi) }}" class="small text-decoration-none">
            <i class="bi bi-arrow-left"></i> Semi {{ $commande->semi->numero }}
        </a>
        <h1 class="h3 fw-bold mb-0">
            Commande de {{ $commande->client->nom }} @include('partials.statut')
        </h1>
        <p class="text-muted mb-0">
            Semi {{ $commande->semi->numero }} · {{ $commande->semi->periode->libelle }}
            · {{ $commande->client->telephone }} · {{ $commande->client->quartier }}
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        @if($commande->reste_a_payer > 0)
            <a href="{{ route('paiements.create', $commande) }}" class="btn btn-success">
                <i class="bi bi-cash-coin"></i> Enregistrer un paiement
            </a>
        @endif
        <a href="{{ route('commandes.edit', $commande) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Modifier</a>
        <form method="POST" action="{{ route('commandes.destroy', $commande) }}"
              onsubmit="return confirm('Supprimer cette commande{{ $commande->paiements->isNotEmpty() ? ' et ses '.$commande->paiements->count().' paiement(s)' : '' }} ?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    {{-- Détail du calcul --}}
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Détail de la commande</div>
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ciment</th>
                        <th class="text-end">Sacs</th>
                        <th class="montant">Prix du sac</th>
                        <th class="montant">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @if($commande->ciment32)
                        <tr>
                            <td>CPJ 32.5</td>
                            <td class="text-end">{{ $commande->quantite32 }}</td>
                            <td class="montant">@fcfa($commande->prix32)</td>
                            <td class="montant">@fcfa($commande->montant32)</td>
                        </tr>
                    @endif
                    @if($commande->ciment42)
                        <tr>
                            <td>CPJ 42.5</td>
                            <td class="text-end">{{ $commande->quantite42 }}</td>
                            <td class="montant">@fcfa($commande->prix42)</td>
                            <td class="montant">@fcfa($commande->montant42)</td>
                        </tr>
                    @endif
                    <tr class="fw-bold">
                        <td>Total</td>
                        <td class="text-end">{{ $commande->quantite_totale }}</td>
                        <td></td>
                        <td class="montant text-success">@fcfa($commande->montant_total)</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-muted">
                            Commission : {{ $commande->quantite_totale }} sacs × @fcfa($commande->prix_commission)
                        </td>
                        <td class="montant fw-semibold">@fcfa($commande->commission_totale)</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Situation --}}
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Situation</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span>Montant total</span><strong>@fcfa($commande->montant_total)</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Déjà payé</span><strong class="text-success">@fcfa($commande->total_paye)</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Reste à payer</span><strong class="text-danger">@fcfa($commande->reste_a_payer)</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Commission prélevée</span><strong>@fcfa($commande->commission_prelevee)</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Commission restante</span><strong>@fcfa($commande->reste_commission)</strong></li>
                <li class="list-group-item d-flex justify-content-between bg-light">
                    <span>Montant banque <small class="text-muted">(payé − commission prélevée)</small></span>
                    <strong>@fcfa($commande->montant_banque)</strong>
                </li>
            </ul>

            @if($commande->montant_total > 0)
                @php $pourcentage = min(100, round($commande->total_paye / $commande->montant_total * 100)); @endphp
                <div class="card-body">
                    <div class="progress" role="progressbar" style="height: 1.25rem">
                        <div class="progress-bar bg-success" style="width: {{ $pourcentage }}%">{{ $pourcentage }} %</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">Historique des paiements</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th class="montant">Montant payé</th>
                    <th class="montant">Commission prélevée</th>
                    <th class="montant">Banque</th>
                    <th>Observation</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($commande->paiements as $paiement)
                    <tr>
                        <td>{{ $paiement->date_paiement->format('d/m/Y') }}</td>
                        <td class="montant">@fcfa($paiement->montant_paye)</td>
                        <td class="montant">@fcfa($paiement->commission_prelevee)</td>
                        <td class="montant">@fcfa($paiement->montant_banque)</td>
                        <td>{{ $paiement->observation }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('paiements.destroy', $paiement) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer ce paiement ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Aucun paiement enregistré.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
