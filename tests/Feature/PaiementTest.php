<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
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
            'commission_prelevee' => 2000,
            'date_paiement' => '2026-07-15',
            'observation' => 'Espèces',
        ])->assertRedirect(route('commandes.show', $this->commande));

        $this->assertDatabaseHas('paiements', ['commande_id' => $this->commande->id, 'montant_paye' => 100000, 'observation' => 'Espèces']);
        $this->assertEquals(280000, $this->commande->fresh()->reste_a_payer);
    }

    public function test_commission_vide_vaut_zero(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 1000,
            'commission_prelevee' => '',
            'date_paiement' => '2026-07-15',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(0, Paiement::sole()->commission_prelevee);
    }

    public function test_commission_superieure_au_reste_refusee(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 1000,
            'commission_prelevee' => 5001,
            'date_paiement' => '2026-07-15',
        ])->assertSessionHasErrors('commission_prelevee');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_versement_superieur_a_la_dette_cree_une_avance(): void
    {
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 500000,
            'commission_prelevee' => 5000,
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
            'prix32' => 3800,
            'prix_commission' => 0,
        ])->assertSessionHasNoErrors();

        // Nouvelle commande de 190 000 : 120 000 prélevés sur l'avance
        $suivante = Commande::latest('id')->first();
        $this->assertEquals(120000, $suivante->total_paye);
        $this->assertEquals(70000, $suivante->reste_a_payer);
        $this->assertEquals(0, $this->commande->client->soldeAvances());
    }

    /**
     * Exemple FONKOU : commandes n° 12 (reste 300 000), n° 15 (500 000), n° 18 (200 000).
     */
    private function commandesFonkou(): array
    {
        $client = $this->commande->client;
        $commande = fn (string $date, float $montant) => Commande::factory()->create([
            'client_id' => $client->id,
            'semi_id' => Semi::factory()->for($this->periode)->create(['date_livraison' => $date]),
            'montant_total' => $montant, 'commission_totale' => 0,
        ]);

        // Créées dans le désordre : l'ordre suit la date du bordereau.
        $n18 = $commande('2026-10-05', 200000);
        $n12 = $commande('2026-09-02', 300000);
        $n15 = $commande('2026-09-10', 500000);
        $this->commande->delete();

        return [$n12, $n15, $n18];
    }

    public function test_le_surplus_paie_les_commandes_suivantes_du_client(): void
    {
        [$n12, $n15, $n18] = $this->commandesFonkou();

        $this->post("/commandes/{$n12->id}/paiements", [
            'montant_paye' => 900000, 'commission_prelevee' => 0, 'date_paiement' => '2026-10-15', 'numero_bv' => '761311',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertEquals(0, $n12->fresh()->reste_a_payer);
        $this->assertEquals(0, $n15->fresh()->reste_a_payer);
        $this->assertEquals(100000, $n18->fresh()->reste_a_payer);
        $this->assertSame(0, $n12->client->avances()->count());

        // Même BV et même date sur chaque part, commission à 0.
        $part = $n15->fresh()->paiements->sole();
        $this->assertSame('761311', $part->numero_bv);
        $this->assertSame('2026-10-15', $part->date_paiement->format('Y-m-d'));
        $this->assertEquals(0, $part->commission_prelevee);
        $this->assertStringContainsString('Surplus du versement du 15/10/2026', $part->observation);
    }

    public function test_le_surplus_restant_devient_une_avance(): void
    {
        [$n12, $n15, $n18] = $this->commandesFonkou();

        $this->post("/commandes/{$n12->id}/paiements", [
            'montant_paye' => 1200000, 'date_paiement' => '2026-10-15',
        ])->assertSessionHasNoErrors();

        foreach ([$n12, $n15, $n18] as $commande) {
            $this->assertSame(Commande::STATUT_PAYEE, $commande->fresh()->statut);
        }
        $this->assertEquals(200000, $n12->client->soldeAvances());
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

    public function test_montant_banque_egal_total_moins_commission(): void
    {
        // 380 000 − 5 000, que la commande soit payée ou non
        $this->assertEquals(375000, $this->commande->montant_banque);

        // Compte qui voit les commissions : affiché dans la liste des commandes.
        $this->get('/commandes')->assertSee(format_fcfa(375000), false);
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
            'commission_prelevee' => 5000,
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
            'commission_prelevee' => 0,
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
