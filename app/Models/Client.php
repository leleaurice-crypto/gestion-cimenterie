<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }
    protected $fillable = [
        'nom',
        'telephone',
        'quartier'
    ];
}
