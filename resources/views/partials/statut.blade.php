@switch($commande->statut)
    @case(\App\Models\Commande::STATUT_PAYEE)
        <span class="badge text-bg-success"><i class="bi bi-check-circle"></i> Payée</span>
        @break
    @case(\App\Models\Commande::STATUT_PARTIELLE)
        <span class="badge text-bg-warning"><i class="bi bi-hourglass-split"></i> Partielle</span>
        @break
    @default
        <span class="badge text-bg-danger"><i class="bi bi-x-circle"></i> Impayée</span>
@endswitch
