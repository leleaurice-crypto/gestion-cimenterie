<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Bordereau de versement bancaire (BV) déposé à la cimenterie pour un bordereau de livraison.
 */
class Versement extends Model
{
    use AppartientAuCommercial, HasFactory;

    protected $fillable = [
        'semi_id',
        'paiement_id',
        'numero_bv',
        'date_versement',
        'montant',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'date_versement' => 'date',
        ];
    }

    public function semi()
    {
        return $this->belongsTo(Semi::class);
    }

    public function paiement()
    {
        return $this->belongsTo(Paiement::class);
    }
}
