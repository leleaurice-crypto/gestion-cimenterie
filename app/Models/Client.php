<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use AppartientAuCommercial, HasFactory;

    protected $fillable = [
        'nom',
        'telephone',
        'quartier',
        // Prix de vente attribués au client, repris automatiquement sur ses commandes.
        'prix32',
        'prix42',
    ];

    protected function casts(): array
    {
        return [
            'prix32' => 'float',
            'prix42' => 'float',
        ];
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    /**
     * Bordereaux (semis) établis au nom du client par la cimenterie.
     */
    public function semis()
    {
        return $this->hasMany(Semi::class);
    }

    public function paiements()
    {
        return $this->hasManyThrough(Paiement::class, Commande::class);
    }

    public function avances()
    {
        return $this->hasMany(Avance::class);
    }

    /**
     * Montant des avances encore disponible pour ce client.
     */
    public function soldeAvances(): float
    {
        return (float) $this->avances()->with('paiements')->get()->sum(fn ($avance) => $avance->solde);
    }
}
