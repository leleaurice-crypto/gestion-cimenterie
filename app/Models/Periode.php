<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periode extends Model
{
    public const NOMS_MOIS = [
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
        'active',
    ];

    protected $casts = [
        'annee' => 'integer',
        'mois' => 'integer',
        'active' => 'boolean',
    ];

    public function semis()
    {
        return $this->hasMany(Semi::class);
    }

    public function getLibelleAttribute(): string
    {
        return $this->nom_mois.' '.$this->annee;
    }

    /**
     * Retourne la période d'un mois donné, en la créant si besoin.
     */
    public static function pour(int $annee, int $mois): self
    {
        return static::firstOrCreate(
            ['annee' => $annee, 'mois' => $mois],
            ['nom_mois' => self::NOMS_MOIS[$mois]]
        );
    }

    /**
     * Crée les 12 mois d'une année s'ils n'existent pas encore.
     */
    public static function creerAnnee(int $annee): void
    {
        foreach (array_keys(self::NOMS_MOIS) as $mois) {
            static::pour($annee, $mois);
        }
    }

    public function precedente(): self
    {
        return $this->mois === 1
            ? static::pour($this->annee - 1, 12)
            : static::pour($this->annee, $this->mois - 1);
    }

    public function suivante(): self
    {
        return $this->mois === 12
            ? static::pour($this->annee + 1, 1)
            : static::pour($this->annee, $this->mois + 1);
    }
}
