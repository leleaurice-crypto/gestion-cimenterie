{{-- Formulaire partagé création / modification d'un compte --}}
@php $soiMeme = $compte->exists && $compte->is(auth()->user()); @endphp

<div class="row">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card">
            <div class="card-body">
                <x-form.errors />

                <form method="POST" action="{{ $action }}" novalidate>
                    @csrf
                    @if($compte->exists) @method('PUT') @endif

                    <x-form.input name="name" label="Nom du commercial" required :value="$compte->name" autofocus autocomplete="off" />
                    <x-form.input name="email" type="email" label="Adresse e-mail (identifiant de connexion)" required :value="$compte->email" autocomplete="off" />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input name="password" type="password" :label="$compte->exists ? 'Nouveau mot de passe' : 'Mot de passe'"
                                          :required="! $compte->exists" autocomplete="new-password"
                                          :aide="$compte->exists ? 'Laissez vide pour ne pas le changer.' : '8 caractères minimum.'" />
                        </div>
                        <div class="col-md-6">
                            <x-form.input name="password_confirmation" type="password" label="Confirmer le mot de passe"
                                          :required="! $compte->exists" autocomplete="new-password" />
                        </div>
                    </div>

                    @if($soiMeme)
                        <p class="small text-secondary"><i class="bi bi-info-circle" aria-hidden="true"></i> Votre propre compte reste actif et administrateur.</p>
                    @else
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" @checked(old('actif', $compte->actif ?? true))>
                            <label class="form-check-label" for="actif">Compte actif <span class="text-secondary small">(décochez pour bloquer la connexion)</span></label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_admin" name="is_admin" value="1" @checked(old('is_admin', $compte->is_admin))>
                            <label class="form-check-label" for="is_admin">Administrateur <span class="text-secondary small">(peut gérer les comptes)</span></label>
                        </div>
                    @endif

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="voit_commissions" name="voit_commissions" value="1"
                               @checked(old('voit_commissions', $compte->voit_commissions))>
                        <label class="form-check-label" for="voit_commissions">Voit les commissions
                            <span class="text-secondary small d-block">Décoché : aucune commission n'apparaît sur ses écrans (compte de démonstration, par exemple).</span>
                        </label>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $compte->exists ? 'Enregistrer les modifications' : 'Créer le compte' }}
                        </button>
                        <a href="{{ route('comptes.index') }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
