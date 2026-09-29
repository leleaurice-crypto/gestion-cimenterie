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
