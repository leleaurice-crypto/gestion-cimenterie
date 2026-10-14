{{--
    Dépôt facultatif à la banque (BV) pour la cimenterie.
    $source : id du champ du montant reçu du client ; $partCimenterie : part cimenterie encore due sur la commande.
--}}
<div class="border rounded-3 p-3 mb-3" data-depot data-depot-source="{{ $source }}" data-part-cimenterie="{{ (float) $partCimenterie }}">
    <div class="fw-semibold mb-1"><i class="bi bi-bank me-1" aria-hidden="true"></i> Dépôt à la banque pour la cimenterie <span class="fw-normal text-secondary">(facultatif)</span></div>
    <p class="small text-secondary mb-3">
        Si vous avez déposé cet argent, indiquez le n° du BV : il sera enregistré sur le bordereau <strong>{{ $bordereau }}</strong>.
        Ce que vous déposez en trop paiera les livraisons suivantes.
    </p>

    <div class="row">
        <div class="col-md-6">
            <x-form.input name="numero_bv" label="N° du BV" :value="$numero ?? null" maxlength="50" />
        </div>
        <div class="col-md-6">
            <x-form.input name="montant_depose" label="Montant déposé" type="number" min="0" step="any" inputmode="decimal"
                          :value="$montant ?? null" suffixe="FCFA" />
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center" style="margin-top:-.5rem">
        <button type="button" class="btn btn-sm btn-outline-primary" data-depot-remplir="part">
            <i class="bi bi-building me-1" aria-hidden="true"></i> Déposer la part cimenterie
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-depot-remplir="tout">
            <i class="bi bi-cash-stack me-1" aria-hidden="true"></i> Déposer tout
        </button>
        <span class="small text-secondary" data-depot-aide aria-live="polite"></span>
    </div>
</div>
