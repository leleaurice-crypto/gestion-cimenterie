<?php

namespace Database\Seeders;

use App\Models\Periode;
use Illuminate\Database\Seeder;

class PeriodeSeeder extends Seeder
{
    /**
     * Crée les 12 périodes de l'année en cours (sans doublon, peut être relancé).
     */
    public function run(): void
    {
        Periode::creerAnnee((int) now()->year);
    }
}
