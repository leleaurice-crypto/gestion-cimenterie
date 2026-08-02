<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    protected $fillable = [
        'annee',
        'mois',
        'nom_mois',
        'active'
    ];


    public function semis()
    {
        return $this->hasMany(Semi::class);
    }
}