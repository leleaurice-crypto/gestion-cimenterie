{{-- Rappel de la commande concernée par le paiement --}}
<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between gap-3">
        <div>
            <div class="small text-muted">Client</div>
            <div class="fw-semibold">{{ $commande->client->nom }}</div>
        </div>
        <div>
            <div class="small text-muted">Montant de la commande</div>
            <div class="fw-semibold">@fcfa($commande->montant_total)</div>
        </div>
        <div>
            <div class="small text-muted">Déjà payé</div>
            <div class="fw-semibold text-success">@fcfa($commande->total_paye)</div>
        </div>
        <div>
            <div class="small text-muted">Reste à payer</div>
            <div class="fw-semibold text-danger">@fcfa($commande->reste_a_payer)</div>
        </div>
        <div>
            <div class="small text-muted">Commission (prélevée / totale)</div>
            <div class="fw-semibold">
                {{ number_format($commande->commission_prelevee, 0, ',', ' ') }} /
                @fcfa($commande->commission_totale)
            </div>
        </div>
    </div>
</div>
