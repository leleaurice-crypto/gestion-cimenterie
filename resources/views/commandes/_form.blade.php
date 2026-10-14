{{-- Formulaire partagé création / modification de commande --}}
@php
    $ciment32 = (bool) old('ciment32', $commande->exists ? $commande->ciment32 : ($errors->any() ? false : true));
    $ciment42 = (bool) old('ciment42', $commande->ciment42);
@endphp

<x-form.errors />

<form method="POST" action="{{ $action }}" data-commande-form novalidate data-stocks='@json($stocks)'>
    @csrf
    @if($commande->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-12 col-lg-8">

            {{-- 1. Client & semi --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">1</span> Client et semi</h2>

                    @if($semis->isEmpty())
                        <div class="alert alert-warning d-flex gap-2 align-items-start">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <div>Aucun semi n'est enregistré pour cette période. <a href="{{ route('semis.create') }}" class="alert-link">Ajouter un semi</a> avant de saisir une commande.</div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.select name="client_id" label="Client" required placeholder="Choisir un client…"
                                           :value="$commande->client_id"
                                           :options="$clients->mapWithKeys(fn ($c) => [$c->id => $c->nom.' — '.$c->telephone])"
                                           :aide="$clients->isEmpty() ? 'Aucun client : créez-en un d\'abord.' : null" />
                            <div class="mb-3 small" style="margin-top:-.5rem">
                                <a href="{{ route('clients.create') }}" target="_blank" rel="noopener">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i> Nouveau client
                                </a>
                                <span class="text-secondary">(s'ouvre dans un nouvel onglet ; rechargez ensuite cette page)</span>
                            </div>
                            @unless($commande->exists)
                                <div class="alert alert-teal py-2 small d-flex gap-2" role="status" hidden data-avance-hint
                                     data-soldes='@json($clients->mapWithKeys(fn ($c) => [$c->id => (float) $c->avances->sum(fn ($a) => $a->solde)])->filter())'>
                                    <i class="bi bi-piggy-bank" aria-hidden="true"></i>
                                    <span></span>
                                </div>
                            @endunless
                        </div>
                        <div class="col-md-6">
                            <x-form.select name="semi_id" label="Semi (camion)" required placeholder="Choisir un semi…"
                                           :value="$commande->semi_id"
                                           :options="$semis->mapWithKeys(fn ($s) => [$s->id => $s->numero.' — '.($s->client?->nom ?? 'client à compléter')])"
                                           aide="Le stock disponible du semi s'affiche sous chaque type de ciment." />
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Ciment --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">2</span> Ciment livré</h2>
                    @error('ciment32')
                        @if(! $errors->has('quantite32'))
                            <div class="alert alert-danger py-2 small">{{ $message }}</div>
                        @endif
                    @enderror

                    <div class="row g-3">
                        @foreach(['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle)
                            @php $actif = $type === '32' ? $ciment32 : $ciment42; @endphp
                            <div class="col-md-6">
                                <div class="ciment-option ciment-{{ $type }} p-3 h-100 {{ $actif ? 'is-active' : '' }}" data-ciment-bloc="{{ $type }}">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" role="switch" value="1"
                                               id="ciment{{ $type }}" name="ciment{{ $type }}" @checked($actif)>
                                        <label class="form-check-label fw-semibold text-ciment-{{ $type }}" for="ciment{{ $type }}">{{ $libelle }}</label>
                                    </div>
                                    <div class="ciment-fields">
                                        <x-form.input :name="'quantite'.$type" label="Quantité" type="number" min="1" step="1" inputmode="numeric"
                                                      :value="$commande->{'quantite'.$type}" suffixe="sacs" />
                                        <div data-stock="{{ $type }}" aria-live="polite" style="margin-top:-.5rem" class="mb-2"></div>
                                        {{-- Prix de vente = prix cimenterie du bordereau + commission par sac (calculé, jamais saisi) --}}
                                        <div class="small" data-prix="{{ $type }}" aria-live="polite"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 3. Commission par sac : toujours saisie, même quand les commissions sont masquées --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">3</span> Commission</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="prix_commission" label="Commission par sac" type="number" min="0" step="any" inputmode="decimal"
                                          required :value="$commande->prix_commission ?? 0" suffixe="FCFA / sac"
                                          aide="Ajoutée au prix cimenterie de chaque sac (32.5 et 42.5) pour fixer le prix de vente. Mettez 0 s'il n'y a pas de commission." />
                        </div>
                    </div>
                </div>
            </div>

            @unless($commande->exists)
                {{-- 4. Paiement reçu à la livraison (facultatif) --}}
                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">4</span> Paiement à la livraison <span class="fw-normal text-secondary small">(facultatif)</span></h2>
                        <div class="row">
                            <div class="col-md-6">
                                <x-form.input name="paiement_montant" label="Montant reçu du client" type="number" min="0" step="any" inputmode="decimal" suffixe="FCFA"
                                              aide="Laissez vide si le client n'a encore rien payé." />
                            </div>
                            <div class="col-md-6">
                                <x-form.input name="paiement_date" label="Date du paiement" type="date" :value="now()->format('Y-m-d')" />
                            </div>
                        </div>

                        @include('paiements._depot', [
                            'source' => 'paiement_montant',
                            'partCimenterie' => 0,
                            'bordereau' => 'choisi',
                        ])
                    </div>
                </div>
            @endunless
        </div>

        {{-- Récapitulatif --}}
        <div class="col-12 col-lg-4">
            <div class="card recap-card">
                <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-calculator" aria-hidden="true"></i> Récapitulatif</h2></div>
                <div class="card-body" aria-live="polite">
                    <div class="recap-line">
                        <span><span class="badge-ciment ciment-32">32.5</span> <span class="small text-secondary d-block mt-1" data-recap="detail32"></span></span>
                        <strong data-recap="montant32">0 FCFA</strong>
                    </div>
                    <div class="recap-line">
                        <span><span class="badge-ciment ciment-42">42.5</span> <span class="small text-secondary d-block mt-1" data-recap="detail42"></span></span>
                        <strong data-recap="montant42">0 FCFA</strong>
                    </div>
                    <div class="recap-line recap-total">
                        <span>Montant total</span>
                        <span data-recap="total">0 FCFA</span>
                    </div>
                    <div class="recap-line text-secondary small">
                        <span>Total sacs</span><span data-recap="sacs">0</span>
                    </div>
                    @commissions
                    <div class="recap-line">
                        <span>Commission</span><strong class="text-warning" data-recap="commission">0 FCFA</strong>
                    </div>
                    <div class="recap-line">
                        <span>Part cimenterie <span class="small text-secondary d-block">Sacs × prix cimenterie</span></span><strong class="text-info" data-recap="banque">0 FCFA</strong>
                    </div>
                    @endcommissions
                    <p class="small text-secondary mb-0 mt-2">
                        <i class="bi bi-info-circle" aria-hidden="true"></i> Montants recalculés et vérifiés à l'enregistrement.
                    </p>
                </div>
                <div class="card-footer bg-white d-grid gap-2">
                    <button type="submit" class="btn btn-primary" @disabled($semis->isEmpty() || $clients->isEmpty())>
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $commande->exists ? 'Enregistrer les modifications' : 'Enregistrer la commande' }}
                    </button>
                    <a href="{{ $commande->exists ? route('commandes.show', $commande) : route('commandes.index') }}" class="btn btn-light">Annuler</a>
                </div>
            </div>
        </div>
    </div>
</form>
