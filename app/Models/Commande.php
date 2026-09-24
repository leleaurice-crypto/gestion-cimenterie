<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Une commande = ce qu'un client a pris sur un semi.
 *
 * Règles de calcul (toutes centralisées ici) :
 *  - Montant 32.5        = quantité 32.5 × prix 32.5 (si le type est coché)
 *  - Montant 42.5        = quantité 42.5 × prix 42.5 (si le type est coché)
 *  - Montant total       = montant 32.5 + montant 42.5
 *  - Commission totale   = nombre total de sacs × commission par sac
 *  - Total payé          = somme des paiements du client
 *  - Reste à payer       = montant total − total payé
 *  - Commission prélevée = somme des commissions retenues sur les paiements
 *  - Reste commission    = commission totale − commission prélevée
 *  - Montant banque      = total payé − commission prélevée
 */
class Commande extends Model
{
    public const STATUT_PAYEE = 'payee';

    public const STATUT_PARTIELLE = 'partielle';

    public const STATUT_IMPAYEE = 'impayee';

    protected $fillable = [
        'semi_id',
        'client_id',

        'ciment32',
        'quantite32',
        'prix32',

        'ciment42',
        'quantite42',
        'prix42',

        'prix_commission',

        'montant_total',
        'commission_totale',
    ];

    protected $casts = [
        'ciment32' => 'boolean',
        'ciment42' => 'boolean',
        'quantite32' => 'integer',
        'quantite42' => 'integer',
        'prix32' => 'float',
        'prix42' => 'float',
        'prix_commission' => 'float',
        'montant_total' => 'float',
        'commission_totale' => 'float',
    ];

    protected static function booted(): void
    {
        // Les montants stockés sont toujours recalculés : impossible
        // d'avoir un total incohérent avec les quantités et les prix.
        static::saving(fn (Commande $commande) => $commande->recalculer());
    }

    /**
     * Applique les règles de calcul au montant total et à la commission.
     */
    public function recalculer(): static
    {
        if (! $this->ciment32) {
            $this->quantite32 = null;
            $this->prix32 = null;
        }

        if (! $this->ciment42) {
            $this->quantite42 = null;
            $this->prix42 = null;
        }

        $this->montant_total = $this->montant32 + $this->montant42;
        $this->commission_totale = $this->quantite_totale * (float) $this->prix_commission;

        return $this;
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function semi()
    {
        return $this->belongsTo(Semi::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class)->orderBy('date_paiement')->orderBy('id');
    }

    public function scopePourPeriode(Builder $query, ?int $periodeId): Builder
    {
        return $query->whereHas('semi', fn ($q) => $q->where('periode_id', $periodeId));
    }

    public function getMontant32Attribute(): float
    {
        return $this->ciment32 ? (int) $this->quantite32 * (float) $this->prix32 : 0;
    }

    public function getMontant42Attribute(): float
    {
        return $this->ciment42 ? (int) $this->quantite42 * (float) $this->prix42 : 0;
    }

    public function getQuantiteTotaleAttribute(): int
    {
        return ($this->ciment32 ? (int) $this->quantite32 : 0)
            + ($this->ciment42 ? (int) $this->quantite42 : 0);
    }

    public function getTypeCimentAttribute(): string
    {
        return collect([
            $this->ciment32 ? '32.5' : null,
            $this->ciment42 ? '42.5' : null,
        ])->filter()->implode(' + ');
    }

    public function getTotalPayeAttribute(): float
    {
        return (float) $this->paiements->sum('montant_paye');
    }

    public function getResteAPayerAttribute(): float
    {
        return max(0, (float) $this->montant_total - $this->total_paye);
    }

    public function getCommissionPreleveeAttribute(): float
    {
        return (float) $this->paiements->sum('commission_prelevee');
    }

    public function getResteCommissionAttribute(): float
    {
        return max(0, (float) $this->commission_totale - $this->commission_prelevee);
    }

    public function getMontantBanqueAttribute(): float
    {
        return $this->total_paye - $this->commission_prelevee;
    }

    public function getStatutAttribute(): string
    {
        if ($this->montant_total > 0 && $this->reste_a_payer <= 0) {
            return self::STATUT_PAYEE;
        }

        return $this->total_paye > 0 ? self::STATUT_PARTIELLE : self::STATUT_IMPAYEE;
    }
}
