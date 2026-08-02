<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semi extends Model
{
   protected $fillable = [
    'numero',
    'nom',
    'periode_id',
    'date_livraison',
];

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }
    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }
}