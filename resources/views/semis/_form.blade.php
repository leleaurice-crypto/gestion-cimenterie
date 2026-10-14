{{-- Formulaire partagé création / modification de semi --}}
@php
    $ciment32 = (bool) old('ciment32', $semi->exists ? $semi->ciment32 : ! $errors->any());
    $ciment42 = (bool) old('ciment42', $semi->ciment42);
@endphp

<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if($semi->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <x-form.errors />

            {{-- 1. Identification --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">1</span> Identification</h2>

                    <div class="alert alert-light border small d-flex gap-2">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        <span>Période : <strong>{{ $semi->exists ? $semi->periode->libelle : request()->attributes->get('periodeCourante')->libelle }}</strong></span>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="numero" label="N° du bordereau de livraison" required :value="$semi->numero" autofocus
                                          aide="Tel qu'il figure sur le bordereau (ex. A202609010123)." />
                        </div>
                        <div class="col-md-6">
                            <x-form.select name="client_id" label="Client du bordereau" required placeholder="Choisir un client…"
                                           :value="$semi->client_id"
                                           :options="$clients->mapWithKeys(fn ($c) => [$c->id => $c->nom.' — '.$c->telephone])"
                                           :aide="$clients->isEmpty() ? 'Aucun client : créez-en un d\'abord.' : 'Client au nom duquel la cimenterie a établi le bordereau.'" />
                            <div class="mb-3 small" style="margin-top:-.5rem">
                                <a href="{{ route('clients.create') }}" target="_blank" rel="noopener">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i> Nouveau client
                                </a>
                                <span class="text-secondary">(s'ouvre dans un nouvel onglet ; rechargez ensuite cette page)</span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="date_livraison" label="Date du bordereau" type="date"
                                          :value="$semi->date_livraison?->format('Y-m-d')" aide="Laissez vide si elle n'est pas encore connue." />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="destination" label="Destination" :value="$semi->destination" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Chargement --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title"><span class="badge rounded-pill text-bg-primary">2</span> Ciment transporté</h2>
                    <p class="small text-secondary" style="margin-top:-.5rem">Quantités et types du bordereau. Les commandes passées sur ce semi ne pourront pas dépasser ces quantités ; le prix cimenterie sert au rapport mensuel.</p>

                    @if($semi->exists && ! $semi->chargementRenseigne() && ! $errors->any())
                        <div class="alert alert-warning py-2 small d-flex gap-2">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <span>Le chargement de ce semi n'a pas encore été renseigné. Indiquez les types et quantités transportés.</span>
                        </div>
                    @endif

                    @error('ciment32')
                        @if(! $errors->has('quantite32'))
                            <div class="alert alert-danger py-2 small">{{ $message }}</div>
                        @endif
                    @enderror

                    <div class="row g-3">
                        @foreach(['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle)
                            @php
                                $actif = $type === '32' ? $ciment32 : $ciment42;
                                $dejaCommande = $semi->exists ? $semi->quantiteCommandee($type) : 0;
                            @endphp
                            <div class="col-md-6">
                                <div class="ciment-option ciment-{{ $type }} p-3 h-100 {{ $actif ? 'is-active' : '' }}" data-ciment-bloc="{{ $type }}">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" role="switch" value="1"
                                               id="ciment{{ $type }}" name="ciment{{ $type }}" @checked($actif)>
                                        <label class="form-check-label fw-semibold text-ciment-{{ $type }}" for="ciment{{ $type }}">{{ $libelle }}</label>
                                    </div>
                                    <div class="ciment-fields">
                                        <x-form.input :name="'quantite'.$type" label="Sacs chargés" type="number" min="{{ max(1, $dejaCommande) }}" step="1" inputmode="numeric"
                                                      :value="$semi->{'quantite'.$type}" suffixe="sacs"
                                                      :aide="$dejaCommande > 0 ? format_nombre($dejaCommande).' sac(s) déjà commandé(s) sur ce semi.' : null" />
                                        <x-form.input :name="'prix'.$type" label="Prix cimenterie du sac" type="number" min="0" step="any" inputmode="decimal"
                                                      :value="$semi->{'prix'.$type}" suffixe="FCFA" />
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $semi->exists ? 'Enregistrer les modifications' : 'Enregistrer le semi' }}
                </button>
                <a href="{{ $semi->exists ? route('semis.show', $semi) : route('semis.index') }}" class="btn btn-light">Annuler</a>
            </div>
        </div>
    </div>
</form>
