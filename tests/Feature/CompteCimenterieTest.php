<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use App\Models\Versement;
use App\Services\CompteCimenterie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Compte auprès de la cimenterie : un BV paie son bordereau, l'excédent paie les livraisons suivantes.
 */
class CompteCimenterieTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connecteAvecPeriode(Periode::factory()->create(['annee' => 2026, 'mois' => 9, 'nom_mois' => 'Septembre']));
    }

    /** Bordereau de 600 sacs de 32.5 à 3 750 : 2 250 000 dus à la cimenterie. */
    private function bordereau(string $numero, string $date): Semi
    {
        return Semi::factory()->for($this->periode)->create([
            'numero' => $numero, 'date_livraison' => $date,
            'ciment32' => true, 'quantite32' => 600, 'prix32' => 3750,
        ]);
    }

    private function bv(Semi $semi, string $numero, float $montant): Versement
    {
        return Versement::factory()->create(['semi_id' => $semi->id, 'numero_bv' => $numero, 'montant' => $montant]);
    }

    public function test_un_bv_paie_son_bordereau(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');
        $this->bv($a, '761311', 1500000);

        $situation = (new CompteCimenterie)->pour($a);
        $this->assertEquals(2250000, $situation['du']);
        $this->assertEquals(750000, $situation['reste']);
        $this->assertSame(CompteCimenterie::PARTIEL, $situation['statut']);

        $this->bv($a, '761354', 750000);
        $this->assertSame(CompteCimenterie::SOLDE, (new CompteCimenterie)->pour($a)['statut']);
    }

    public function test_l_excedent_paie_la_livraison_suivante(): void
    {
        $b = $this->bordereau('B2', '2026-09-10');
        $a = $this->bordereau('A1', '2026-09-02');
        $this->bv($a, '356266', 3000000);   // 750 000 de trop
        $this->bv($b, '761354', 1500000);

        $compte = new CompteCimenterie;

        $this->assertSame(CompteCimenterie::SOLDE, $compte->pour($a)['statut']);
        $this->assertEquals(750000, $compte->pour($a)['excedent']);

        $this->assertSame(CompteCimenterie::SOLDE, $compte->pour($b)['statut']);
        $this->assertSame([['numero_bv' => '356266', 'montant' => 750000.0]], $compte->pour($b)['reports']);
        $this->assertEquals(0, $compte->avoir());

        $this->get("/semis/{$b->id}")->assertOk()->assertSee("Report d'avoir", false)->assertSee('356266');
    }

    public function test_l_excedent_ne_paie_pas_une_livraison_anterieure(): void
    {
        $avant = $this->bordereau('A1', '2026-09-02');
        $apres = $this->bordereau('B2', '2026-09-10');
        $this->bv($apres, '1', 2500000);

        $compte = new CompteCimenterie;
        $this->assertSame(CompteCimenterie::NON_SOLDE, $compte->pour($avant)['statut']);
        // Pas de livraison suivante : l'excédent reste en avoir.
        $this->assertEquals(250000, $compte->avoir());
    }

    public function test_ajout_et_suppression_d_un_bv_sur_le_bordereau(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');

        $this->post("/semis/{$a->id}/versements", ['numero_bv' => '761311', 'date_versement' => '2026-09-03', 'montant' => 2250000])
            ->assertRedirect(route('semis.show', $a));
        $this->post("/semis/{$a->id}/versements", ['numero_bv' => '761311', 'date_versement' => '2026-09-03', 'montant' => 1])
            ->assertSessionHasErrors('numero_bv');

        $this->get('/semis')->assertSee('Soldé');

        // Un bordereau qui a des BV ne peut pas être supprimé.
        $this->delete("/semis/{$a->id}")->assertSessionHas('error');

        $this->delete('/versements/'.Versement::sole()->id)->assertRedirect(route('semis.show', $a));
        $this->assertDatabaseCount('versements', 0);
    }

    public function test_commande_avec_paiement_et_bv_a_la_livraison(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');
        $client = Client::factory()->create();

        $this->post('/commandes', [
            'client_id' => $client->id, 'semi_id' => $a->id,
            'ciment32' => '1', 'quantite32' => 600, 'prix_commission' => 50,
            'paiement_montant' => 2280000, 'paiement_date' => '2026-09-02',
            'numero_bv' => '761311', 'montant_depose' => 2250000,
        ])->assertSessionHasNoErrors();

        $commande = Commande::sole();
        $this->assertEquals(2280000, $commande->montant_total);
        $this->assertSame(Commande::STATUT_PAYEE, $commande->statut);
        $this->assertEquals(30000, $commande->commission_encaissee);

        $versement = Versement::sole();
        $this->assertSame($a->id, $versement->semi_id);
        $this->assertSame(Paiement::sole()->id, $versement->paiement_id);
        $this->assertSame(CompteCimenterie::SOLDE, (new CompteCimenterie)->pour($a)['statut']);
    }

    public function test_commande_sans_paiement(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');

        $this->post('/commandes', [
            'client_id' => Client::factory()->create()->id, 'semi_id' => $a->id,
            'ciment32' => '1', 'quantite32' => 100, 'prix_commission' => 50, 'paiement_date' => '2026-09-02',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('paiements', 0);
        $this->assertDatabaseCount('versements', 0);
    }

    public function test_le_ciment_distribue_a_un_autre_client_paie_le_bordereau_du_titulaire(): void
    {
        $skz = Client::factory()->create(['nom' => 'ETS SKZ']);
        $fonkou = Client::factory()->create(['nom' => 'FONKOU']);
        $a = Semi::factory()->for($this->periode)->create(['client_id' => $skz->id, 'ciment32' => true, 'quantite32' => 600, 'prix32' => 3750]);

        $this->post('/commandes', [
            'client_id' => $fonkou->id, 'semi_id' => $a->id, 'ciment32' => '1', 'quantite32' => 200, 'prix_commission' => 100,
            'paiement_montant' => 770000, 'paiement_date' => '2026-09-05', 'numero_bv' => '761311', 'montant_depose' => 750000,
        ])->assertSessionHasNoErrors();

        // Les 750 000 déposés sont portés au bordereau de SKZ.
        $situation = (new CompteCimenterie)->pour($a);
        $this->assertEquals(1500000, $situation['reste']);
        $this->get("/semis/{$a->id}")->assertSee('Paiement de FONKOU');
    }

    public function test_correction_du_prix_cimenterie_recalcule_les_commandes(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');
        $commande = Commande::factory()->create(['semi_id' => $a->id, 'quantite32' => 100, 'prix32' => 3800, 'prix_commission' => 50]);

        $this->put("/semis/{$a->id}", [
            'numero' => 'A1', 'client_id' => $a->client_id, 'date_livraison' => '2026-09-02',
            'ciment32' => '1', 'quantite32' => 600, 'prix32' => 3700,
        ])->assertSessionHasNoErrors();

        $commande->refresh();
        $this->assertEquals(3750, $commande->prix32);
        $this->assertEquals(375000, $commande->montant_total);
        $this->assertEquals(370000, $commande->part_cimenterie);
    }

    public function test_rapport_avec_bv_et_mode_achat(): void
    {
        $a = $this->bordereau('A1', '2026-09-02');
        $b = $this->bordereau('B2', '2026-09-10');
        $this->bv($a, '356266', 3000000);
        $this->bv($b, '761354', 1500000);

        $feuille = IOFactory::load($this->get('/rapport/excel')->assertOk()->getFile()->getPathname())->getActiveSheet();

        $this->assertSame('356266', $feuille->getCell('L9')->getValue());
        $this->assertSame('CASH BANK', $feuille->getCell('M9')->getValue());
        $this->assertSame('761354, report 356266', $feuille->getCell('L10')->getValue());
    }
}
