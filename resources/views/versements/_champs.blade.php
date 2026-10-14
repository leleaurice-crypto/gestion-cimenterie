{{-- Champs d'un versement à la cimenterie (BV) --}}
<div class="row">
    <div class="col-md-6">
        <x-form.input name="numero_bv" label="N° du BV" required :value="$versement->numero_bv" maxlength="50" />
    </div>
    <div class="col-md-6">
        <x-form.input name="date_versement" label="Date du versement" type="date" required
                      :value="$versement->date_versement?->format('Y-m-d') ?? now()->format('Y-m-d')" />
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <x-form.input name="montant" label="Montant déposé" type="number" min="0" step="any" inputmode="decimal" required
                      :value="$versement->montant" suffixe="FCFA" :aide="$aide ?? null" />
    </div>
    <div class="col-md-6">
        <x-form.input name="observation" label="Observation" :value="$versement->observation" maxlength="1000" />
    </div>
</div>
