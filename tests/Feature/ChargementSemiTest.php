<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Semi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChargementSemiTest extends TestCase
{
    use RefreshDatabase;

    private Semi $semi;
    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connecteAvecPeriode();
        $this->client = Client::factory()->create();

        // Semi chargé de 600 sacs de 32.5 et 200 sacs de 42.5
        $this->semi = Semi::factory()->for($this->periode)->create([
            'ciment32' => true, 'quantite32' => 600,
            'ciment42' => true, 'quantite42' => 200,
        ]);
    }

    private function commander(array $surcharge = [], ?Semi $semi = null)
    {
        return $this->post('/commandes', array_merge([
            'client_id' => $this->client->id,
            'semi_id' => ($semi ?? $this->semi)->id,
            'ciment32' => '1',
            'quantite32' => 400,
            'prix_commission' => 50,
        ], $surcharge));
    }

    public function test_enregistrement_du_chargement(): void
    {
        $this->post('/semis', ['numero' => 'LT-9', 'client_id' => $this->client->id, 'prix32' => 3750, 'prix42' => 4550, 'ciment32' => '1', 'quantite32' => 600, 'quantite42' => 99])
            ->assertSessionHasNoErrors();

        $semi = Semi::where('numero', 'LT-9')->sole();
        $this->assertTrue($semi->ciment32);
        $this->assertSame(600, $semi->quantite32);
        $this->assertFalse($semi->ciment42);
        $this->assertNull($semi->quantite42);
    }

    public function test_type_et_quantite_obligatoires(): void
    {
        $this->post('/semis', ['numero' => 'LT-9', 'client_id' => $this->client->id, 'prix32' => 3750, 'prix42' => 4550])->assertSessionHasErrors('ciment32');
        $this->post('/semis', ['numero' => 'LT-9', 'client_id' => $this->client->id, 'prix32' => 3750, 'prix42' => 4550, 'ciment32' => '1'])->assertSessionHasErrors('quantite32');
    }

    public function test_commande_dans_la_limite_du_stock(): void
    {
        $this->commander()->assertSessionHasNoErrors();
        $this->commander(['quantite32' => 200])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->semi->fresh()->quantiteRestante('32'));
    }

    public function test_commande_au_dela_du_stock_refusee(): void
    {
        $this->commander()->assertSessionHasNoErrors();

        $this->commander(['quantite32' => 201])->assertSessionHasErrors('quantite32');
        $this->assertSame(1, Commande::count());
    }

    public function test_limite_par_type(): void
    {
        $this->commander(['ciment42' => '1', 'quantite42' => 201, 'prix42' => 4650])
            ->assertSessionHasErrors('quantite42');
    }

    public function test_type_non_transporte_refuse(): void
    {
        $semi32 = Semi::factory()->for($this->periode)->create(['ciment32' => true, 'quantite32' => 100]);

        $this->commander(['ciment32' => null, 'ciment42' => '1', 'quantite42' => 10, 'prix42' => 4650], $semi32)
            ->assertSessionHasErrors('quantite42');
    }

    public function test_modification_compte_la_quantite_de_la_commande_elle_meme(): void
    {
        $this->commander(['quantite32' => 600])->assertSessionHasNoErrors();
        $commande = Commande::sole();

        // Modifier la même commande sans changer la quantité reste possible
        $this->put("/commandes/{$commande->id}", [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '1',
            'quantite32' => 600,
            'prix_commission' => 0, // prix de vente = prix cimenterie 3 750
        ])->assertSessionHasNoErrors();

        $this->assertEquals(2250000, $commande->fresh()->montant_total);
    }

    public function test_chargement_inferieur_au_deja_commande_refuse(): void
    {
        $this->commander()->assertSessionHasNoErrors();

        $this->put("/semis/{$this->semi->id}", [
            'numero' => $this->semi->numero, 'client_id' => $this->client->id, 'prix32' => 3750, 'prix42' => 4550,
            'ciment32' => '1', 'quantite32' => 399,
            'ciment42' => '1', 'quantite42' => 200,
        ])->assertSessionHasErrors('quantite32');

        // Décocher un type déjà commandé est aussi refusé
        $this->put("/semis/{$this->semi->id}", [
            'numero' => $this->semi->numero, 'client_id' => $this->client->id, 'prix32' => 3750, 'prix42' => 4550,
            'ciment42' => '1', 'quantite42' => 200,
        ])->assertSessionHasErrors('quantite32');
    }

    public function test_semi_ancien_non_renseigne_sans_limite(): void
    {
        $ancien = Semi::factory()->for($this->periode)->create();

        $this->commander(['quantite32' => 5000], $ancien)->assertSessionHasNoErrors();
        $this->get('/semis')->assertSee('À compléter');
    }

    public function test_formulaire_affiche_le_stock(): void
    {
        $this->commander()->assertSessionHasNoErrors();

        $this->get('/commandes/create')->assertOk()->assertSee('data-stocks', false)->assertSee('"restant32":200', false);
        $this->get("/semis/{$this->semi->id}")->assertOk()->assertSee('Reste : 200');
    }
}
