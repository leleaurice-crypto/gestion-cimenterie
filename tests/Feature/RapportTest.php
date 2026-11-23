<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class RapportTest extends TestCase
{
    use RefreshDatabase;

    private Client $skz;
    private Client $fonkou;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connecteAvecPeriode(Periode::factory()->create(['annee' => 2026, 'mois' => 9, 'nom_mois' => 'Septembre']));
        $this->skz = Client::factory()->create(['nom' => 'ETS SKZ', 'telephone' => '699558928']);
        $this->fonkou = Client::factory()->create(['nom' => 'Quincaillerie FONKOU']);
    }

    // --- Bordereaux (semis) ------------------------------------------------

    public function test_le_semi_est_etabli_au_nom_d_un_client(): void
    {
        $this->get('/semis/create')->assertOk()->assertSee('ETS SKZ')->assertSee('Quincaillerie FONKOU');

        $this->post('/semis', [
            'numero' => 'A202609010123', 'client_id' => $this->skz->id, 'date_livraison' => '2026-09-02',
            'ciment32' => '1', 'quantite32' => 600,
        ])->assertSessionHasNoErrors();

        $semi = Semi::where('numero', 'A202609010123')->firstOrFail();
        $this->assertSame($this->skz->id, $semi->client_id);
        $this->assertEquals(30, $semi->tonnes);
    }

    public function test_client_obligatoire(): void
    {
        $this->post('/semis', ['numero' => 'A1', 'ciment32' => '1', 'quantite32' => 600])
            ->assertSessionHasErrors('client_id');
    }

    public function test_client_d_un_autre_commercial_refuse(): void
    {
        $autre = Client::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->post('/semis', ['numero' => 'A1', 'client_id' => $autre->id, 'ciment32' => '1', 'quantite32' => 600])
            ->assertSessionHasErrors('client_id');
    }

    public function test_client_titulaire_d_un_bordereau_non_supprimable(): void
    {
        Semi::factory()->for($this->periode)->create(['client_id' => $this->skz->id]);

        $this->delete("/clients/{$this->skz->id}")->assertSessionHas('error');
        $this->assertModelExists($this->skz);
    }

    // --- Paiement : n° du BV bancaire ---------------------------------------

    public function test_le_paiement_porte_le_numero_du_bv(): void
    {
        $commande = Commande::factory()->create(['semi_id' => Semi::factory()->for($this->periode)]);

        $this->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 100000, 'date_paiement' => '2026-09-05', 'numero_bv' => '761311',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('paiements', ['commande_id' => $commande->id, 'numero_bv' => '761311']);
    }

    // --- Rapport mensuel ---------------------------------------------------

    private function bordereauxDeSeptembre(): void
    {
        // Bordereau au nom de SKZ, dont le ciment est distribué à FONKOU :
        // vendu 3 800 avec 50 de commission → prix cimenterie 3 750.
        $skz = Semi::factory()->for($this->periode)->create([
            'numero' => 'A202609010123', 'client_id' => $this->skz->id, 'date_livraison' => '2026-09-02',
            'ciment32' => true, 'quantite32' => 600,
        ]);
        $commande = Commande::factory()->create([
            'semi_id' => $skz->id, 'client_id' => $this->fonkou->id,
            'ciment32' => true, 'quantite32' => 600, 'prix32' => 3800, 'prix_commission' => 50,
        ]);
        Paiement::factory()->create(['commande_id' => $commande->id, 'numero_bv' => '761311', 'date_paiement' => '2026-09-03']);
        Paiement::factory()->create(['commande_id' => $commande->id, 'numero_bv' => '356266', 'date_paiement' => '2026-09-10']);

        // Bordereau mixte 32.5 / 42.5, servi à deux clients avec des commissions différentes.
        $mixte = Semi::factory()->for($this->periode)->create([
            'numero' => 'A202609020031', 'client_id' => $this->fonkou->id, 'date_livraison' => '2026-09-03',
            'ciment32' => true, 'quantite32' => 340, 'ciment42' => true, 'quantite42' => 300,
        ]);
        Commande::factory()->create([
            'semi_id' => $mixte->id, 'client_id' => $this->fonkou->id,
            'ciment32' => true, 'quantite32' => 340, 'prix32' => 3800, 'prix_commission' => 50,
        ]);
        Commande::factory()->create([
            'semi_id' => $mixte->id, 'client_id' => $this->skz->id,
            'ciment32' => false, 'quantite32' => null, 'prix32' => null,
            'ciment42' => true, 'quantite42' => 300, 'prix42' => 4650, 'prix_commission' => 100,
        ]);
    }

    public function test_prix_cimenterie_deduit_des_commandes(): void
    {
        $this->bordereauxDeSeptembre();

        $mixte = Semi::with('commandes')->where('numero', 'A202609020031')->firstOrFail();
        $this->assertEquals(3750, $mixte->prixCimenterie('32'));
        $this->assertEquals(4550, $mixte->prixCimenterie('42'));
        $this->assertEquals(340 * 3750 + 300 * 4550, $mixte->montant_cimenterie);
    }

    public function test_apercu_du_rapport(): void
    {
        $this->bordereauxDeSeptembre();

        $this->get('/rapport')->assertOk()
            ->assertSeeInOrder(['A202609010123', 'A202609020031'])
            ->assertSee('ETS SKZ')
            ->assertSee('32.5,42.5')
            ->assertSee('761311, 356266');
    }

    public function test_bordereau_sans_commande_signale_a_completer(): void
    {
        // Ni prix cimenterie saisi ni commande : le prix du bordereau est inconnu.
        \App\Models\PrixCimenterie::query()->delete();

        Semi::factory()->for($this->periode)->create([
            'numero' => 'A202609090001', 'client_id' => $this->skz->id, 'date_livraison' => '2026-09-09',
            'ciment32' => true, 'quantite32' => 600,
        ]);

        $this->get('/rapport')->assertOk()->assertSee('1 bordereau(x) incomplet(s)', false);
    }

    public function test_rapport_excel_au_nom_du_client_du_bordereau(): void
    {
        $this->bordereauxDeSeptembre();

        $reponse = $this->get('/rapport/excel?objectif=100&remarques=Retards+de+livraison')->assertOk();
        $this->assertStringContainsString('RAPPORT MOIS DE SEPTEMBRE 2026', $reponse->headers->get('content-disposition'));

        $feuille = IOFactory::load($reponse->getFile()->getPathname())->getActiveSheet();

        $this->assertSame('SN', $feuille->getCell('B8')->getValue());
        $this->assertSame('ETS SKZ', $feuille->getCell('C9')->getValue());   // titulaire, pas FONKOU
        $this->assertSame('699558928', $feuille->getCell('D9')->getValue());
        $this->assertSame('02/09/2026', $feuille->getCell('E9')->getFormattedValue());
        $this->assertSame('A202609010123', $feuille->getCell('F9')->getValue());
        $this->assertEquals(30, $feuille->getCell('G9')->getValue());
        $this->assertSame('32.5', $feuille->getCell('H9')->getValue());
        $this->assertSame('BAFOUSSAM', $feuille->getCell('I9')->getValue());
        $this->assertEquals(3750, $feuille->getCell('J9')->getValue());
        $this->assertEquals(2250000, $feuille->getCell('K9')->getValue());
        $this->assertSame('761311, 356266', $feuille->getCell('L9')->getValue());
        $this->assertSame('CASH BANK', $feuille->getCell('M9')->getValue());

        $this->assertSame('32.5,42.5', $feuille->getCell('H10')->getValue());
        $this->assertSame('3750 , 4550', $feuille->getCell('J10')->getValue());
        $this->assertEquals(2640000, $feuille->getCell('K10')->getValue());
        $this->assertSame('', (string) $feuille->getCell('L10')->getValue());

        // Modèle de la cimenterie : logos, en-tête et 25 lignes numérotées avant les totaux.
        $this->assertCount(2, $feuille->getDrawingCollection());
        $this->assertStringStartsWith('SUIVI DES VENTES CLIENTS POUR', $feuille->getCell('E4')->getValue());
        $this->assertEquals(25, $feuille->getCell('B33')->getValue());
        $this->assertNull($feuille->getCell('C11')->getValue());

        $this->assertSame('TOTAL DES SACS DISTRIBUES', $feuille->getCell('B34')->getValue());
        $this->assertEquals(1240, $feuille->getCell('G34')->getValue());
        $this->assertEquals(62, $feuille->getCell('G35')->getValue());
        $this->assertEquals(100, $feuille->getCell('G36')->getValue());
        $this->assertEqualsWithDelta(0.62, $feuille->getCell('G37')->getCalculatedValue(), 0.0001);
        $this->assertSame('Retards de livraison', $feuille->getCell('H35')->getValue());
    }

    public function test_plus_de_bordereaux_que_de_lignes_du_modele(): void
    {
        for ($i = 1; $i <= 27; $i++) {
            $this->post('/semis', [
                'numero' => 'BL'.$i, 'client_id' => $this->skz->id, 'date_livraison' => '2026-09-02',
                'ciment32' => '1', 'quantite32' => 600,
            ])->assertSessionHasNoErrors();
        }

        $feuille = IOFactory::load($this->get('/rapport/excel')->assertOk()->getFile()->getPathname())->getActiveSheet();

        // Deux lignes ajoutées dans le cadre ; totaux et remarques décalés d'autant.
        $this->assertEquals(27, $feuille->getCell('B35')->getValue());
        $this->assertSame('BL27', $feuille->getCell('F35')->getValue());
        $this->assertSame('TOTAL DES SACS DISTRIBUES', $feuille->getCell('B36')->getValue());
        $this->assertEquals(27 * 600, $feuille->getCell('G36')->getValue());
        $this->assertArrayHasKey('H37:M39', $feuille->getMergeCells());
    }

    public function test_rapport_a_imprimer_au_format_de_la_cimenterie(): void
    {
        $this->bordereauxDeSeptembre();

        $this->get('/rapport/imprimer?objectif=100&remarques=Retards+de+livraison')
            ->assertOk()
            ->assertSee('images/rapport/logo-cimaco.png', false)
            ->assertSee('images/rapport/sacs-cimaco.png', false)
            ->assertSee('SUIVI DES VENTES CLIENTS POUR')
            ->assertSeeInOrder(['ETS SKZ', '699558928', '02/09/2026', 'A202609010123', '30 tonnes'])
            ->assertSee('<td class="sn">25</td>', false)
            ->assertSeeInOrder(['TOTAL EN TONNE', '62 tonnes', '100 tonnes', '62 %'])
            ->assertSee('Retards de livraison');

        $this->get('/rapport/imprimer?objectif=-5')->assertSessionHasErrors('objectif');
    }
}
