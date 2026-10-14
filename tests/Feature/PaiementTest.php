<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use App\Models\Versement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use RefreshDatabase;

    private Commande $commande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connecteAvecPeriode();
        // montant_total 380 000, commission 5 000
        $this->commande = Commande::factory()->for(Semi::factory()->for($this->periode))->create();
    }

    public function test_enregistrement_d_un_paiement(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 100000,
            'date_paiement' => '2026-07-15',
            'observation' => 'Espèces',
        ])->assertRedirect(route('commandes.show', $this->commande));

        $this->assertDatabaseHas('paiements', ['commande_id' => $this->commande->id, 'montant_paye' => 100000, 'observation' => 'Espèces']);
        $this->assertEquals(280000, $this->commande->fresh()->reste_a_payer);
    }

    public function test_paiement_avec_bv_enregistre_le_versement_sur_le_bordereau(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 380000,
            'date_paiement' => '2026-07-15',
            'numero_bv' => '761311',
            'montant_depose' => 375000,
        ])->assertSessionHasNoErrors();

        $versement = Versement::sole();
        $this->assertSame($this->commande->semi_id, $versement->semi_id);
        $this->assertSame(Paiement::sole()->id, $versement->paiement_id);
        $this->assertEquals(375000, $versement->montant);
        $this->assertSame('2026-07-15', $versement->date_versement->format('Y-m-d'));
    }

    public function test_bv_facultatif_mais_montant_depose_exige_avec_le_numero(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 1000, 'date_paiement' => '2026-07-15', 'numero_bv' => '761311',
        ])->assertSessionHasErrors('montant_depose');

        $this->post("/commandes/{$this->commande->id}/paiements", ['montant_paye' => 1000, 'date_paiement' => '2026-07-15'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('versements', 0);
    }

    public function test_numero_de_bv_unique(): void
    {
        Versement::factory()->create(['semi_id' => $this->commande->semi_id, 'numero_bv' => '761311']);

        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 1000, 'date_paiement' => '2026-07-15', 'numero_bv' => '761311', 'montant_depose' => 1000,
        ])->assertSessionHasErrors('numero_bv');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_modification_du_bv_d_un_paiement(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 100000, 'date_paiement' => '2026-07-15', 'numero_bv' => 'A1', 'montant_depose' => 100000,
        ]);
        $paiement = Paiement::sole();

        $this->put("/paiements/{$paiement->id}", [
            'montant_paye' => 100000, 'date_paiement' => '2026-07-15', 'numero_bv' => 'A1', 'montant_depose' => 98000,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(98000, Versement::sole()->montant);

        // Numéro effacé : le BV est retiré.
        $this->put("/paiements/{$paiement->id}", ['montant_paye' => 100000, 'date_paiement' => '2026-07-15'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('versements', 0);
    }

    public function test_versement_superieur_a_la_dette_cree_une_avance(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 500000,
            'date_paiement' => '2026-07-15',
        ])->assertSessionHasNoErrors();

        // 380 000 soldent la commande, 120 000 deviennent une avance du client
        $this->assertEquals(380000, Paiement::sole()->montant_paye);
        $this->assertSame(Commande::STATUT_PAYEE, $this->commande->fresh()->statut);

        $avance = $this->commande->client->avances()->sole();
        $this->assertEquals(120000, $avance->montant);
        $this->assertSame('2026-07-15', $avance->date_avance->format('Y-m-d'));
        $this->assertEquals(120000, $this->commande->client->soldeAvances());
    }

    public function test_excedent_preleve_sur_la_commande_suivante(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 500000,
            'date_paiement' => '2026-07-15',
        ]);

        $this->post('/commandes', [
            'client_id' => $this->commande->client_id,
            'semi_id' => $this->commande->semi_id,
            'ciment32' => '1',
            'quantite32' => 50,
            'prix_commission' => 50, // 3 750 + 50 = 3 800 le sac
        ])->assertSessionHasNoErrors();

        // Nouvelle commande de 190 000 : 120 000 prélevés sur l'avance
        $suivante = Commande::latest('id')->first();
        $this->assertEquals(120000, $suivante->total_paye);
        $this->assertEquals(70000, $suivante->reste_a_payer);
        $this->assertEquals(0, $this->commande->client->soldeAvances());
    }

    public function test_versement_sur_commande_deja_soldee_devient_avance(): void
    {
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 380000]);

        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 50000,
            'date_paiement' => '2026-07-15',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Paiement::count());
        $this->assertEquals(50000, $this->commande->client->soldeAvances());
    }

    public function test_le_client_paie_d_abord_la_part_cimenterie_puis_la_commission(): void
    {
        // 380 000 = part cimenterie 375 000 (100 sacs × 3 750) + commission 5 000
        $this->assertEquals(375000, $this->commande->part_cimenterie);

        Paiement::factory()->for($this->commande)->create(['montant_paye' => 374000]);
        $this->assertEquals(0, $this->commande->fresh()->commission_encaissee);

        Paiement::factory()->for($this->commande)->create(['montant_paye' => 3000]);
        $commande = $this->commande->fresh();
        $this->assertEquals(375000, $commande->part_cimenterie_encaissee);
        $this->assertEquals(2000, $commande->commission_encaissee);
        $this->assertEquals(3000, $commande->reste_commission);

        $this->get('/commandes')->assertDontSee(format_fcfa(375000), false);
        $this->afficherCommissions()->get('/commandes')->assertSee(format_fcfa(375000), false);
    }

    public function test_date_obligatoire(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", ['montant_paye' => 1000])
            ->assertSessionHasErrors('date_paiement');
    }

    public function test_modification_conserve_date_et_observation(): void
    {
        $paiement = Paiement::factory()->for($this->commande)->create(['montant_paye' => 100000]);

        $this->put("/paiements/{$paiement->id}", [
            'montant_paye' => 380000,
            'date_paiement' => '2026-07-20',
            'observation' => 'Solde',
        ])->assertRedirect(route('commandes.show', $this->commande));

        $paiement->refresh();
        $this->assertEquals(380000, $paiement->montant_paye);
        $this->assertSame('2026-07-20', $paiement->date_paiement->format('Y-m-d'));
        $this->assertSame('Solde', $paiement->observation);
        $this->assertSame(Commande::STATUT_PAYEE, $this->commande->fresh()->statut);
    }

    public function test_modification_au_dela_du_reste_refusee(): void
    {
        $paiement = Paiement::factory()->for($this->commande)->create(['montant_paye' => 100000]);
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 200000]);

        // Disponible pour ce paiement : 380 000 − 200 000 = 180 000
        $this->put("/paiements/{$paiement->id}", [
            'montant_paye' => 180001,
            'date_paiement' => '2026-07-20',
        ])->assertSessionHasErrors('montant_paye');

        $this->assertEquals(100000, $paiement->fresh()->montant_paye);
    }

    public function test_suppression(): void
    {
        $paiement = Paiement::factory()->for($this->commande)->create();

        $this->delete("/paiements/{$paiement->id}")->assertRedirect(route('commandes.show', $this->commande));
        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_liste_des_paiements_de_la_periode(): void
    {
        Paiement::factory()->for($this->commande)->create(['observation' => 'Visible']);
        Paiement::factory()->create(['observation' => 'Autre période']);

        $this->get('/paiements')->assertOk()->assertSee('Visible')->assertDontSee('Autre période');
    }
}
