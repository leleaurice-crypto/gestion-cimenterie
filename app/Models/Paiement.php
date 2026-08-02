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
        'observation'
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

}