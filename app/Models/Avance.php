<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Avance extends Model
{
    use AppartientAuCommercial, HasFactory;

    protected $fillable = [
        'client_id',
        'montant',
        'date_avance',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'date_avance' => 'date',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Paiements de commandes prélevés sur cette avance.
     */
    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }

    public function getMontantUtiliseAttribute()
    {
        return $this->paiements->sum('montant_paye');
    }

    public function getSoldeAttribute()
    {
        return $this->montant - $this->montant_utilise;
    }
}
