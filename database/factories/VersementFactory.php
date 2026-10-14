<?php

namespace Database\Factories;

use App\Models\Semi;
use App\Models\Versement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Versement>
 */
class VersementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'semi_id' => Semi::factory(),
            'numero_bv' => fake()->unique()->numerify('######'),
            'date_versement' => now()->toDateString(),
            'montant' => 100000,
        ];
    }
}
