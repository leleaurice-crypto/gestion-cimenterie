<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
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

    public function getTotalPayeAttribute()
    {
        return $this->paiements->sum('montant_paye');
    }

    public function getResteAPayerAttribute()
    {
        return $this->montant_total - $this->total_paye;
    }

    public function getCommissionPreleveeAttribute()
    {
        return $this->paiements->sum('commission_prelevee');
    }

    public function getResteCommissionAttribute()
    {
        return $this->commission_totale - $this->commission_prelevee;
    }
}

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commande1 extends Model
{
    protected $fillable = [
        'semi_id',
        'client_id',

        // Nouveaux champs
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

    public function getTotalPayeAttribute()
    {
        return $this->paiements->sum('montant_paye');
    }

    public function getResteAPayerAttribute()
    {
        return $this->montant_total - $this->total_paye;
    }

    public function getCommissionPreleveeAttribute()
    {
        return $this->paiements->sum('commission_prelevee');
    }

    public function getResteCommissionAttribute()
    {
        return $this->commission_totale - $this->commission_prelevee;
    }
}