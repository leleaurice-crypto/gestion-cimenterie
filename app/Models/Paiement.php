<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use AppartientAuCommercial, HasFactory;

    protected $fillable = [
        'commande_id',
        'avance_id',
        'montant_paye',
        'date_paiement',
        'observation'
    ];

    protected function casts(): array
    {
        return [
            'date_paiement' => 'date',
        ];
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    /**
     * Dépôt à la banque (BV) saisi avec ce paiement, le cas échéant.
     */
    public function versement()
    {
        return $this->hasOne(Versement::class);
    }

    public function avance()
    {
        return $this->belongsTo(Avance::class);
    }
}
