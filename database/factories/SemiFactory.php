<?php

namespace Database\Factories;

use App\Models\Client;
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
            'client_id' => Client::factory(),
            'numero' => fake()->unique()->bothify('SEMI-###??'),
            'date_livraison' => null,
            'destination' => 'BAFOUSSAM',
            'prix32' => 3750,
            'prix42' => 4550,
        ];
    }
}
