<?php

namespace Database\Factories;

use App\Models\Commande;
use App\Models\Paiement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paiement>
 */
class PaiementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'commande_id' => Commande::factory(),
            'montant_paye' => 100000,
            'commission_prelevee' => 0,
            'date_paiement' => now()->toDateString(),
            'observation' => null,
        ];
    }
}
