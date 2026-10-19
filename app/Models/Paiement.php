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
        'commission_prelevee',
        'numero_bv',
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

    public function avance()
    {
        return $this->belongsTo(Avance::class);
    }
}
