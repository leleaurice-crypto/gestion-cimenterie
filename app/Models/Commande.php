<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use AppartientAuCommercial, HasFactory;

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
        'commission_totale'
    ];

    protected function casts(): array
    {
        return [
            'ciment32' => 'boolean',
            'ciment42' => 'boolean',
            'quantite32' => 'integer',
            'quantite42' => 'integer',
        ];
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
        return $this->hasMany(Paiement::class);
    }

    /**
     * Commandes dont le semi appartient à la période donnée.
     */
    public function scopeDePeriode(Builder $query, int $periodeId): Builder
    {
        return $query->whereHas('semi', fn ($q) => $q->where('periode_id', $periodeId));
    }

    /**
     * Calcule le montant total et la commission d'une commande.
     *
     * Seules les quantités des types de ciment cochés sont prises en compte,
     * pour le montant comme pour la commission.
     *
     * @return array{montant_total: float, commission_totale: float}
     */
    public static function calculerMontants(array $donnees): array
    {
        $quantite32 = ! empty($donnees['ciment32']) ? (float) ($donnees['quantite32'] ?? 0) : 0;
        $quantite42 = ! empty($donnees['ciment42']) ? (float) ($donnees['quantite42'] ?? 0) : 0;

        $montant32 = $quantite32 * (float) ($donnees['prix32'] ?? 0);
        $montant42 = $quantite42 * (float) ($donnees['prix42'] ?? 0);

        return [
            'montant_total' => $montant32 + $montant42,
            'commission_totale' => ($quantite32 + $quantite42) * (float) ($donnees['prix_commission'] ?? 0),
        ];
    }

    /**
     * Prix de vente d'un sac par type coché : prix cimenterie du bordereau + commission par sac.
     *
     * @return array{prix32: ?float, prix42: ?float}
     */
    public static function prixDeVente(Semi $semi, array $donnees): array
    {
        $commission = (float) ($donnees['prix_commission'] ?? 0);

        return [
            'prix32' => ! empty($donnees['ciment32']) ? (float) $semi->prix32 + $commission : null,
            'prix42' => ! empty($donnees['ciment42']) ? (float) $semi->prix42 + $commission : null,
        ];
    }

    public function getQuantiteTotaleAttribute()
    {
        return ($this->quantite32 ?? 0) + ($this->quantite42 ?? 0);
    }

    public function getTotalPayeAttribute()
    {
        return $this->paiements->sum('montant_paye');
    }

    public function getResteAPayerAttribute()
    {
        return $this->montant_total - $this->total_paye;
    }

    /**
     * Part de la cimenterie : sacs × prix cimenterie (montant total moins la commission).
     */
    public function getPartCimenterieAttribute()
    {
        return $this->montant_total - $this->commission_totale;
    }

    /**
     * Ce que le client a payé couvre d'abord la part cimenterie, puis la commission.
     */
    public function getPartCimenterieEncaisseeAttribute()
    {
        return max(0, min($this->total_paye, $this->part_cimenterie));
    }

    public function getCommissionEncaisseeAttribute()
    {
        return max(0, min($this->commission_totale, $this->total_paye - $this->part_cimenterie));
    }

    public function getResteCommissionAttribute()
    {
        return $this->commission_totale - $this->commission_encaissee;
    }

    public function getStatutAttribute(): string
    {
        if ($this->reste_a_payer <= 0) {
            return self::STATUT_PAYEE;
        }

        return $this->total_paye > 0 ? self::STATUT_PARTIELLE : self::STATUT_IMPAYEE;
    }

    /**
     * Pourcentage payé, borné entre 0 et 100.
     */
    public function getTauxPaiementAttribute(): int
    {
        if ($this->montant_total <= 0) {
            return 100;
        }

        return (int) max(0, min(100, round($this->total_paye / $this->montant_total * 100)));
    }
}
