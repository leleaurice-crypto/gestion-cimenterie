<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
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
            'destination' => 'BAFOUSSAM', 'ciment32' => '1', 'quantite32' => 600, 'prix32' => 3750,
        ])->assertSessionHasNoErrors();

        $semi = Semi::where('numero', 'A202609010123')->firstOrFail();
        $this->assertSame($this->skz->id, $semi->client_id);
        $this->assertEquals(30, $semi->tonnes);
        $this->assertEquals(2250000, $semi->montant_cimenterie);
    }

    public function test_client_et_prix_obligatoires(): void
    {
        $this->post('/semis', ['numero' => 'A1', 'ciment32' => '1', 'quantite32' => 600])
            ->assertSessionHasErrors(['client_id', 'prix32']);
    }

    public function test_client_d_un_autre_commercial_refuse(): void
    {
        $autre = Client::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->post('/semis', ['numero' => 'A1', 'client_id' => $autre->id, 'ciment32' => '1', 'quantite32' => 600, 'prix32' => 3750])
            ->assertSessionHasErrors('client_id');
    }

    public function test_client_titulaire_d_un_bordereau_non_supprimable(): void
    {
        Semi::factory()->for($this->periode)->create(['client_id' => $this->skz->id]);

        $this->delete("/clients/{$this->skz->id}")->assertSessionHas('error');
        $this->assertModelExists($this->skz);
    }

    // --- Rapport mensuel ---------------------------------------------------

    private function bordereauxDeSeptembre(): void
    {
        // Bordereau au nom de SKZ, dont le ciment est en partie distribué à FONKOU.
        $skz = Semi::factory()->for($this->periode)->create([
            'numero' => 'A202609010123', 'client_id' => $this->skz->id, 'date_livraison' => '2026-09-02',
            'ciment32' => true, 'quantite32' => 600, 'prix32' => 3750,
        ]);
        Commande::factory()->create(['semi_id' => $skz->id, 'client_id' => $this->fonkou->id, 'ciment32' => true, 'quantite32' => 600, 'prix32' => 3800]);

        // Bordereau mixte 32.5 / 42.5
        Semi::factory()->for($this->periode)->create([
            'numero' => 'A202609020031', 'client_id' => $this->fonkou->id, 'date_livraison' => '2026-09-03',
            'ciment32' => true, 'quantite32' => 340, 'prix32' => 3750,
            'ciment42' => true, 'quantite42' => 300, 'prix42' => 4550,
        ]);
    }

    public function test_apercu_du_rapport(): void
    {
        $this->bordereauxDeSeptembre();

        $this->get('/rapport')->assertOk()
            ->assertSeeInOrder(['A202609010123', 'A202609020031'])
            ->assertSee('ETS SKZ')
            ->assertSee('32.5,42.5');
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
        $this->assertEquals(2250000, $feuille->getCell('K9')->getValue());

        $this->assertSame('32.5,42.5', $feuille->getCell('H10')->getValue());
        $this->assertSame('3750 , 4550', $feuille->getCell('J10')->getValue());
        $this->assertEquals(2640000, $feuille->getCell('K10')->getValue());

        $this->assertSame('TOTAL DES SACS DISTRIBUES', $feuille->getCell('B11')->getValue());
        $this->assertEquals(1240, $feuille->getCell('G11')->getValue());
        $this->assertEquals(62, $feuille->getCell('G12')->getValue());
        $this->assertEquals(100, $feuille->getCell('G13')->getValue());
        $this->assertEqualsWithDelta(0.62, $feuille->getCell('G14')->getCalculatedValue(), 0.0001);
        $this->assertSame('Retards de livraison', $feuille->getCell('H12')->getValue());
    }
}
