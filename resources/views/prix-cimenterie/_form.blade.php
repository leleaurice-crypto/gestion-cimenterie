{{-- Formulaire partagé ajout / modification d'un prix cimenterie --}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if($prix->exists) @method('PUT') @endif

    <x-form.select name="type" label="Type de ciment" required placeholder="Choisir…"
                   :value="$prix->type" :options="\App\Models\PrixCimenterie::TYPES" />

    <x-form.input name="prix" label="Prix d'un sac à la cimenterie" type="number" min="1" step="any" inputmode="decimal"
                  required :value="$prix->prix" suffixe="FCFA / sac" />

    <x-form.input name="date_application" label="Applicable à partir du" type="date" required
                  :value="$prix->date_application?->format('Y-m-d')"
                  aide="Ce prix s'applique aux bordereaux livrés à partir de cette date, jusqu'au prix suivant." />

    <div class="d-flex flex-wrap gap-2 pt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $prix->exists ? 'Enregistrer les modifications' : 'Enregistrer le prix' }}
        </button>
        @if($prix->exists)
            <a href="{{ route('prix-cimenterie.index') }}" class="btn btn-light">Annuler</a>
        @endif
    </div>
</form>
