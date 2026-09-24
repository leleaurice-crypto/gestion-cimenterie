<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Periode;
use App\Models\Semi;
use Illuminate\Database\Seeder;

/**
 * Données fictives pour tester ou présenter l'application :
 *   php artisan db:seed --class=DemoSeeder
 * À ne PAS lancer sur la base contenant vos vraies données.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $periode = Periode::pour((int) now()->year, (int) now()->month);

        $clients = collect([
            ['nom' => 'Quincaillerie Le Bâtisseur', 'telephone' => '677 00 00 01', 'quartier' => 'Tamdja'],
            ['nom' => 'Ets Fotso & Fils', 'telephone' => '699 00 00 02', 'quartier' => 'Marché A'],
            ['nom' => 'Chantier Kouogueu', 'telephone' => '655 00 00 03', 'quartier' => 'Djeleng'],
            ['nom' => 'Dépôt Tchinda', 'telephone' => '670 00 00 04', 'quartier' => 'Banengo'],
        ])->map(fn ($c) => Client::create($c));

        $semis = collect([
            ['numero' => 'DEMO-LT-101', 'nom' => 'Chauffeur Paul', 'date_livraison' => now()->startOfMonth()->addDays(2)],
            ['numero' => 'DEMO-LT-102', 'nom' => 'Chauffeur Jean', 'date_livraison' => now()->startOfMonth()->addDays(9)],
        ])->map(fn ($s) => Semi::create($s + ['periode_id' => $periode->id]));

        $commande = fn (array $attributs) => Commande::create($attributs + [
            'ciment32' => false, 'ciment42' => false, 'prix_commission' => 100,
        ]);

        $c1 = $commande(['semi_id' => $semis[0]->id, 'client_id' => $clients[0]->id, 'ciment32' => true, 'quantite32' => 200, 'prix32' => 4700]);
        $c2 = $commande(['semi_id' => $semis[0]->id, 'client_id' => $clients[1]->id, 'ciment32' => true, 'quantite32' => 100, 'prix32' => 4700, 'ciment42' => true, 'quantite42' => 50, 'prix42' => 5500]);
        $commande(['semi_id' => $semis[1]->id, 'client_id' => $clients[2]->id, 'ciment42' => true, 'quantite42' => 150, 'prix42' => 5500]);
        $c4 = $commande(['semi_id' => $semis[1]->id, 'client_id' => $clients[3]->id, 'ciment32' => true, 'quantite32' => 250, 'prix32' => 4700]);

        $c1->paiements()->create(['montant_paye' => 940000, 'commission_prelevee' => 20000, 'date_paiement' => now()->startOfMonth()->addDays(3)]);
        $c2->paiements()->create(['montant_paye' => 400000, 'commission_prelevee' => 7500, 'date_paiement' => now()->startOfMonth()->addDays(5), 'observation' => 'Orange Money']);
        $c4->paiements()->create(['montant_paye' => 600000, 'commission_prelevee' => 12000, 'date_paiement' => now()->startOfMonth()->addDays(10)]);
    }
}
