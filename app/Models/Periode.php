<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    use HasFactory;

    public const MOIS = [
        1 => 'Janvier',
        2 => 'Février',
        3 => 'Mars',
        4 => 'Avril',
        5 => 'Mai',
        6 => 'Juin',
        7 => 'Juillet',
        8 => 'Août',
        9 => 'Septembre',
        10 => 'Octobre',
        11 => 'Novembre',
        12 => 'Décembre',
    ];

    protected $fillable = [
        'annee',
        'mois',
        'nom_mois',
        'active'
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'mois' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function semis()
    {
        return $this->hasMany(Semi::class);
    }

    public function commandes()
    {
        return $this->hasManyThrough(Commande::class, Semi::class);
    }

    public function getLibelleAttribute(): string
    {
        return $this->nom_mois.' '.$this->annee;
    }

    public function estMoisCourant(): bool
    {
        return $this->annee === (int) now()->year && $this->mois === (int) now()->month;
    }

    /**
     * Crée les 12 périodes d'une année (sans doublon).
     */
    public static function creerAnnee(int $annee): int
    {
        $crees = 0;

        foreach (self::MOIS as $numero => $nom) {
            $periode = self::firstOrCreate(
                ['annee' => $annee, 'mois' => $numero],
                ['nom_mois' => $nom]
            );

            $crees += $periode->wasRecentlyCreated ? 1 : 0;
        }

        return $crees;
    }
}
