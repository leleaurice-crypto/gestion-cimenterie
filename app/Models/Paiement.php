<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = [
        'commande_id',
        'montant_paye',
        'commission_prelevee',
        'date_paiement',
        'observation',
    ];

    protected $casts = [
        'montant_paye' => 'float',
        'commission_prelevee' => 'float',
        'date_paiement' => 'date',
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function getMontantBanqueAttribute(): float
    {
        return $this->montant_paye - $this->commission_prelevee;
    }
}
