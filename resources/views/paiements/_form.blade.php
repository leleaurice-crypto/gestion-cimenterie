{{--
    $resteMax / $commissionMax : ce qui peut encore être payé / prélevé sur la commande
    (en modification, les montants du paiement modifié sont inclus).
--}}
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label" for="montant_paye">Montant payé (FCFA) <span class="text-danger">*</span></label>
        <input type="number" min="1" step="any" inputmode="decimal" required
               name="montant_paye" id="montant_paye"
               class="form-control form-control-lg @error('montant_paye') is-invalid @enderror"
               value="{{ old('montant_paye', (float) $paiement->montant_paye) }}">
        @error('montant_paye')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">
            Maximum : @fcfa($resteMax)
            <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="toutPayer">tout payer</button>
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="commission_prelevee">Commission prélevée (FCFA)</label>
        <input type="number" min="0" step="any" inputmode="decimal"
               name="commission_prelevee" id="commission_prelevee"
               class="form-control form-control-lg @error('commission_prelevee') is-invalid @enderror"
               value="{{ old('commission_prelevee', (float) $paiement->commission_prelevee) }}">
        @error('commission_prelevee')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">
            Disponible : @fcfa($commissionMax)
            <span id="suggestionCommission"></span>
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="date_paiement">Date du paiement <span class="text-danger">*</span></label>
        <input type="date" required name="date_paiement" id="date_paiement"
               class="form-control form-control-lg @error('date_paiement') is-invalid @enderror"
               value="{{ old('date_paiement', $paiement->date_paiement?->format('Y-m-d')) }}">
        @error('date_paiement')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="observation">Observation</label>
        <textarea name="observation" id="observation" rows="2" class="form-control"
                  placeholder="ex. versement Orange Money, reçu n°…">{{ old('observation', $paiement->observation) }}</textarea>
    </div>

    <div class="col-12">
        <div class="apercu p-3">
            <div class="row text-center">
                <div class="col-4">
                    <div class="small text-muted">Reste après ce paiement</div>
                    <div class="fw-bold fs-5 text-danger" id="apercuReste"></div>
                </div>
                <div class="col-4">
                    <div class="small text-muted">Commission restante</div>
                    <div class="fw-bold fs-5" id="apercuCommission"></div>
                </div>
                <div class="col-4">
                    <div class="small text-muted">À verser en banque</div>
                    <div class="fw-bold fs-5" id="apercuBanque"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const resteMax = {{ (float) $resteMax }};
    const commissionMax = {{ (float) $commissionMax }};
    // Part de commission contenue dans chaque franc encore dû
    const taux = resteMax > 0 ? Math.min(1, commissionMax / resteMax) : 0;

    const montant = document.getElementById('montant_paye');
    const commission = document.getElementById('commission_prelevee');
    const fcfa = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' FCFA';
    const suggerer = () => Math.min(commissionMax, Math.round((parseFloat(montant.value) || 0) * taux));

    // Tant que l'utilisateur ne touche pas la commission, elle suit le montant au prorata
    let commissionManuelle = {{ $errors->any() || $paiement->exists ? 'true' : 'false' }};

    function recalculer() {
        if (!commissionManuelle) {
            commission.value = suggerer();
        }

        const m = parseFloat(montant.value) || 0;
        const c = parseFloat(commission.value) || 0;

        document.getElementById('apercuReste').textContent = fcfa(Math.max(0, resteMax - m));
        document.getElementById('apercuCommission').textContent = fcfa(Math.max(0, commissionMax - c));
        document.getElementById('apercuBanque').textContent = fcfa(m - c);
        document.getElementById('suggestionCommission').innerHTML = commissionManuelle
            ? '· <a href="#" id="appliquerSuggestion">proposer ' + fcfa(suggerer()) + '</a>'
            : '· calculée au prorata';
    }

    montant.addEventListener('input', recalculer);
    commission.addEventListener('input', () => { commissionManuelle = true; recalculer(); });

    document.getElementById('toutPayer').addEventListener('click', () => {
        montant.value = resteMax;
        recalculer();
    });

    document.addEventListener('click', e => {
        if (e.target.id === 'appliquerSuggestion') {
            e.preventDefault();
            commissionManuelle = false;
            recalculer();
        }
    });

    recalculer();
})();
</script>
@endpush
