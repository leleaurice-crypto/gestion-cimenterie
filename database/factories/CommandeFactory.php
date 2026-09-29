<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Semi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commande>
 */
class CommandeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'semi_id' => Semi::factory(),
            'client_id' => Client::factory(),
            'ciment32' => true,
            'quantite32' => 100,
            'prix32' => 3800,
            'ciment42' => false,
            'quantite42' => null,
            'prix42' => null,
            'prix_commission' => 50,
            'montant_total' => 380000,
            'commission_totale' => 5000,
        ];
    }
}
