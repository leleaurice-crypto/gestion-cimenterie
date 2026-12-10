{{-- Formulaire partagé création / modification de client --}}
<div class="row">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card">
            <div class="card-body">
                <x-form.errors />

                <form method="POST" action="{{ $action }}" novalidate>
                    @csrf
                    @if($client->exists) @method('PUT') @endif

                    <x-form.input name="nom" label="Nom du client" required :value="$client->nom" autofocus autocomplete="off" />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="telephone" label="Téléphone" type="tel" required :value="$client->telephone"
                                          inputmode="tel" autocomplete="off" />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="quartier" label="Quartier" required :value="$client->quartier" autocomplete="off" />
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="prix32" label="Prix de vente CPJ 32.5" type="number" min="0" step="any" inputmode="decimal"
                                          :value="$client->prix32" suffixe="FCFA / sac" />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="prix42" label="Prix de vente CPJ 42.5" type="number" min="0" step="any" inputmode="decimal"
                                          :value="$client->prix42" suffixe="FCFA / sac" />
                        </div>
                    </div>
                    <p class="small text-secondary mt-n2">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        Repris automatiquement sur les nouvelles commandes du client (modifiable sur une commande). Changer ce prix ne modifie pas les commandes déjà enregistrées.
                    </p>

                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $client->exists ? 'Enregistrer les modifications' : 'Enregistrer le client' }}
                        </button>
                        <a href="{{ $client->exists ? route('clients.show', $client) : route('clients.index') }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
