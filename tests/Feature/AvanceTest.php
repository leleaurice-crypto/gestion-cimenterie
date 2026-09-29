<?php

namespace Tests\Feature;

use App\Models\Avance;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvanceTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;
    private Semi $semi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connecteAvecPeriode();
        $this->client = Client::factory()->create();
        $this->semi = Semi::factory()->for($this->periode)->create();
    }

    private function nouvelleCommande(int $quantite = 100, int $prix = 3800): void
    {
        // 100 × 3 800 = 380 000 FCFA par défaut
        $this->post('/commandes', [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '1',
            'quantite32' => $quantite,
            'prix32' => $prix,
            'prix_commission' => 50,
        ])->assertSessionHasNoErrors();
    }

    private function avance(float $montant, string $date = '2026-07-01'): Avance
    {
        return $this->client->avances()->create(['montant' => $montant, 'date_avance' => $date]);
    }

    public function test_enregistrement_d_une_avance(): void
    {
        $this->post("/clients/{$this->client->id}/avances", [
            'montant' => 500000,
            'date_avance' => '2026-07-01',
            'observation' => 'Versement espèces',
        ])->assertRedirect(route('clients.show', $this->client));

        $this->assertDatabaseHas('avances', ['client_id' => $this->client->id, 'montant' => 500000]);
        $this->assertEquals(500000, $this->client->soldeAvances());
    }

    public function test_montant_obligatoire_et_positif(): void
    {
        $this->post("/clients/{$this->client->id}/avances", ['montant' => 0, 'date_avance' => '2026-07-01'])
            ->assertSessionHasErrors('montant');
    }

    public function test_avance_prelevee_automatiquement_a_la_creation_de_commande(): void
    {
        $this->avance(500000);

        $this->nouvelleCommande();

        $commande = Commande::sole();
        $paiement = Paiement::sole();

        $this->assertEquals(380000, $paiement->montant_paye);
        $this->assertEquals(0, $paiement->commission_prelevee);
        $this->assertNotNull($paiement->avance_id);
        $this->assertSame('2026-07-01', $paiement->date_paiement->format('Y-m-d'));
        $this->assertSame(Commande::STATUT_PAYEE, $commande->fresh()->statut);
        $this->assertEquals(120000, $this->client->soldeAvances());
    }

    public function test_avance_insuffisante_paiement_partiel(): void
    {
        $this->avance(100000);

        $this->nouvelleCommande();

        $commande = Commande::sole();
        $this->assertEquals(280000, $commande->reste_a_payer);
        $this->assertSame(Commande::STATUT_PARTIELLE, $commande->statut);
        $this->assertEquals(0, $this->client->soldeAvances());
    }

    public function test_plusieurs_avances_les_plus_anciennes_d_abord(): void
    {
        $recente = $this->avance(300000, '2026-07-10');
        $ancienne = $this->avance(200000, '2026-07-01');

        $this->nouvelleCommande();

        $this->assertEquals(0, $ancienne->fresh()->solde);
        $this->assertEquals(120000, $recente->fresh()->solde);
        $this->assertSame(2, Paiement::count());
        $this->assertEquals(380000, Commande::sole()->total_paye);
    }

    public function test_avance_d_un_autre_client_non_utilisee(): void
    {
        Client::factory()->create()->avances()->create(['montant' => 500000, 'date_avance' => '2026-07-01']);

        $this->nouvelleCommande();

        $this->assertSame(0, Paiement::count());
    }

    public function test_prelevement_manuel_sur_commande_existante(): void
    {
        $this->nouvelleCommande();
        $commande = Commande::sole();
        $this->avance(50000);

        $this->post("/commandes/{$commande->id}/prelever-avance")->assertRedirect(route('commandes.show', $commande));

        $this->assertEquals(330000, $commande->fresh()->reste_a_payer);

        // Plus rien à prélever : aucun paiement supplémentaire
        $this->post("/commandes/{$commande->id}/prelever-avance")->assertSessionHas('info');
        $this->assertSame(1, Paiement::count());
    }

    public function test_supprimer_le_paiement_rend_le_montant_a_l_avance(): void
    {
        $avance = $this->avance(500000);
        $this->nouvelleCommande();

        $this->delete('/paiements/'.Paiement::sole()->id)->assertRedirect();

        $this->assertEquals(500000, $avance->fresh()->solde);
    }

    public function test_supprimer_la_commande_rend_le_montant_a_l_avance(): void
    {
        $avance = $this->avance(500000);
        $this->nouvelleCommande();

        $this->delete('/commandes/'.Commande::sole()->id)->assertRedirect();

        $this->assertEquals(500000, $avance->fresh()->solde);
    }

    public function test_paiement_issu_d_avance_plafonne_par_l_avance(): void
    {
        $this->avance(100000);
        $this->nouvelleCommande();
        $paiement = Paiement::sole();

        $this->put("/paiements/{$paiement->id}", [
            'montant_paye' => 150000,
            'commission_prelevee' => 0,
            'date_paiement' => '2026-07-01',
        ])->assertSessionHasErrors('montant_paye');

        $this->assertEquals(100000, $paiement->fresh()->montant_paye);
    }

    public function test_avance_utilisee_non_supprimable_et_montant_minimum(): void
    {
        $avance = $this->avance(500000);
        $this->nouvelleCommande();

        $this->delete("/avances/{$avance->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('avances', ['id' => $avance->id]);

        $this->put("/avances/{$avance->id}", ['montant' => 300000, 'date_avance' => '2026-07-01'])
            ->assertSessionHasErrors('montant');

        $this->put("/avances/{$avance->id}", ['montant' => 400000, 'date_avance' => '2026-07-01'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(20000, $avance->fresh()->solde);
    }

    public function test_client_avec_avance_non_supprimable(): void
    {
        $this->avance(1000);

        $this->delete("/clients/{$this->client->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('clients', ['id' => $this->client->id]);
    }

    public function test_pages_des_avances(): void
    {
        $avance = $this->avance(500000);
        $this->nouvelleCommande();
        $commande = Commande::sole();

        $this->get('/avances')->assertOk()->assertSee($this->client->nom);
        $this->get("/clients/{$this->client->id}/avances/create")->assertOk();
        $this->get("/avances/{$avance->id}/edit")->assertOk();
        $this->get("/clients/{$this->client->id}")->assertOk()->assertSee('Commande n° '.$commande->id);
        $this->get("/commandes/{$commande->id}")->assertOk()->assertSee('Avance');
        $this->get('/commandes/create')->assertOk()->assertSee('data-avance-hint', false);
    }
}
