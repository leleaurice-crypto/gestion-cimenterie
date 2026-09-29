<?php

namespace Database\Factories;

use App\Models\Periode;
use App\Models\Semi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semi>
 */
class SemiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'periode_id' => Periode::factory(),
            'numero' => fake()->unique()->bothify('SEMI-###??'),
            'nom' => fake()->lastName(),
            'date_livraison' => null,
        ];
    }
}
