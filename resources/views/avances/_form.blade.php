{{-- Formulaire partagé création / modification d'avance --}}
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-body">
                <x-form.errors />

                <form method="POST" action="{{ $action }}" novalidate>
                    @csrf
                    @if($avance->exists) @method('PUT') @endif

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="montant" label="Montant versé" type="number" min="0" step="any" inputmode="decimal"
                                          required :value="$avance->montant" suffixe="FCFA" autofocus
                                          :aide="$avance->exists && $avance->montant_utilise > 0 ? 'Minimum : '.format_fcfa($avance->montant_utilise).' (déjà utilisé)' : null" />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="date_avance" label="Date du versement" type="date" required
                                          :value="$avance->date_avance?->format('Y-m-d') ?? now()->format('Y-m-d')" />
                        </div>
                    </div>

                    <x-form.textarea name="observation" label="Observation" :value="$avance->observation" rows="2"
                                     aide="Facultatif : mode de paiement, référence du reçu…" maxlength="1000" />

                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $avance->exists ? 'Enregistrer les modifications' : 'Enregistrer l\'avance' }}
                        </button>
                        <a href="{{ route('clients.show', $client) }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0" style="background: rgba(13, 148, 136, .07)">
            <div class="card-body">
                <h2 class="card-title-sm mb-2"><i class="bi bi-lightbulb text-teal" aria-hidden="true"></i> Comment fonctionne une avance ?</h2>
                <ul class="small mb-0 ps-3">
                    <li class="mb-1">L'avance est rattachée au client <strong>{{ $client->nom }}</strong>, sans commande.</li>
                    <li class="mb-1">À chaque <strong>nouvelle commande</strong> de ce client, le montant disponible est <strong>prélevé automatiquement</strong> (jusqu'au montant de la commande).</li>
                    <li class="mb-1">Pour une commande déjà existante, utilisez le bouton « Prélever sur l'avance » de la commande.</li>
                    <li>Chaque prélèvement apparaît comme un paiement de la commande ; le supprimer rend le montant à l'avance.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
