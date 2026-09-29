<?php

namespace Database\Factories;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periode>
 */
class PeriodeFactory extends Factory
{
    public function definition(): array
    {
        $mois = fake()->numberBetween(1, 12);

        return [
            // Année unique pour respecter la contrainte (annee, mois)
            'annee' => fake()->unique()->numberBetween(2030, 2999),
            'mois' => $mois,
            'nom_mois' => Periode::MOIS[$mois],
            'active' => true,
        ];
    }
}
