{{-- Formulaire partagé création / modification de paiement --}}
@php
    // Plafonds identiques à ceux vérifiés par le serveur
    $resteDisponible = $commande->reste_a_payer + ($paiement->exists ? $paiement->montant_paye : 0);
    $commissionDisponible = $commande->reste_commission + ($paiement->exists ? $paiement->commission_prelevee : 0);
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-body">
                <x-form.errors />

                <form method="POST" action="{{ $action }}" novalidate>
                    @csrf
                    @if($paiement->exists) @method('PUT') @endif

                    <div class="row">
                        <div class="col-md-6">
                            @if($paiement->exists)
                                <x-form.input name="montant_paye" label="Montant payé" type="number" min="0" step="any" inputmode="decimal"
                                              :max="$resteDisponible" required :value="$paiement->montant_paye" suffixe="FCFA"
                                              :aide="'Maximum : '.format_fcfa($resteDisponible)" autofocus />
                            @else
                                <x-form.input name="montant_paye" label="Montant versé" type="number" min="0" step="any" inputmode="decimal"
                                              required :value="$paiement->montant_paye" suffixe="FCFA" autofocus
                                              data-reste="{{ (float) $resteDisponible }}"
                                              data-autres-dettes="{{ (float) ($autresDettes ?? 0) }}"
                                              :aide="'Reste à payer : '.format_fcfa($resteDisponible).'. Si le client verse plus, le surplus paie ses autres commandes impayées, puis devient une avance.'" />
                                <div class="alert alert-teal py-2 small d-flex gap-2" role="status" hidden data-excedent-hint>
                                    <i class="bi bi-piggy-bank" aria-hidden="true"></i><span></span>
                                </div>
                            @endif
                            @if($resteDisponible > 0)
                                <button type="button" class="btn btn-sm btn-outline-success mb-3" style="margin-top:-.5rem"
                                        data-fill-target="montant_paye" data-fill-value="{{ (float) $resteDisponible }}">
                                    <i class="bi bi-check2-all me-1" aria-hidden="true"></i> Solder le reste
                                </button>
                            @endif
                        </div>
                        @commissions
                        <div class="col-md-6">
                            {{-- Proposition au prorata du versement (modifiable) : commission × versé ÷ montant de la commande --}}
                            <x-form.input name="commission_prelevee" label="Commission prélevée" type="number" min="0" step="any" inputmode="decimal"
                                          required :max="$commissionDisponible" :value="$paiement->commission_prelevee" suffixe="FCFA"
                                          :data-commission-taux="$commande->montant_total > 0 ? $commande->commission_totale / $commande->montant_total : 0"
                                          :data-commission-max="(float) $commissionDisponible"
                                          :data-reste-commande="(float) $resteDisponible"
                                          :aide="'Proposée au prorata du versement, modifiable. Commission restante : '.format_fcfa($commissionDisponible).' · 0 si aucune.'" />
                        </div>
                        @endcommissions
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="date_paiement" label="Date du paiement" type="date" required
                                          :value="$paiement->date_paiement?->format('Y-m-d') ?? now()->format('Y-m-d')" />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="numero_bv" label="N° du BV bancaire" :value="$paiement->numero_bv" maxlength="50"
                                          :aide="'Bordereau de versement déposé à la banque pour le BL '.$commande->semi->numero.'. Repris dans le rapport mensuel.'" />
                        </div>
                    </div>

                    <x-form.textarea name="observation" label="Observation" :value="$paiement->observation" rows="2"
                                     aide="Facultatif : mode de paiement, référence, remarque…" maxlength="1000" />

                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $paiement->exists ? 'Enregistrer les modifications' : 'Enregistrer le paiement' }}
                        </button>
                        <a href="{{ route('commandes.show', $commande) }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title-sm"><i class="bi bi-receipt" aria-hidden="true"></i> Commande n° {{ $commande->id }}</h2>
                <x-statut-badge :statut="$commande->statut" />
            </div>
            <div class="card-body">
                <div class="fw-semibold">{{ $commande->client->nom }}</div>
                <div class="small text-secondary mb-3">Semi {{ $commande->semi->numero }} · <x-ciment-badges :commande="$commande" /></div>

                <dl class="row money-summary mb-0">
                    <dt class="col-7">Montant total</dt><dd class="col-5"><x-money :montant="$commande->montant_total" /></dd>
                    <dt class="col-7">Déjà payé</dt><dd class="col-5 text-success"><x-money :montant="$commande->total_paye" /></dd>
                    <dt class="col-7">Reste à payer</dt><dd class="col-5 text-danger"><x-money :montant="$commande->reste_a_payer" /></dd>
                    @commissions<dt class="col-7 border-top pt-2 mt-1">Commission restante</dt><dd class="col-5 border-top pt-2 mt-1 text-warning"><x-money :montant="$commande->reste_commission" /></dd>@endcommissions
                </dl>
            </div>
        </div>
    </div>
</div>
