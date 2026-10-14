<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandeTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(Semi $semi, Client $client, array $surcharge = []): array
    {
        return array_merge([
            'semi_id' => $semi->id,
            'client_id' => $client->id,
            'ciment32' => '1',
            'quantite32' => 500,
            'ciment42' => '1',
            'quantite42' => 160,
            'prix_commission' => 50,
        ], $surcharge);
    }

    public function test_creation_avec_les_deux_types_de_ciment(): void
    {
        $this->connecteAvecPeriode();
        // Prix cimenterie du bordereau de juillet : 3 750 et 4 600
        $semi = Semi::factory()->for($this->periode)->create(['prix32' => 3750, 'prix42' => 4600]);
        $client = Client::factory()->create();

        $this->post('/commandes', $this->donnees($semi, $client))->assertRedirect();

        // Même résultat que la commande n° 1 réelle : prix de vente = prix cimenterie + 50,
        // 500×3800 + 160×4650, commission 660×50
        $commande = Commande::sole();
        $this->assertEquals(2644000, $commande->montant_total);
        $this->assertEquals(33000, $commande->commission_totale);
        $this->assertEquals(3800, $commande->prix32);
        $this->assertEquals(4650, $commande->prix42);
        $this->assertTrue($commande->ciment32);
        $this->assertTrue($commande->ciment42);
    }

    public function test_le_prix_envoye_par_le_navigateur_est_ignore(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create(['prix32' => 3750]);

        $this->post('/commandes', $this->donnees($semi, Client::factory()->create(), ['ciment42' => null, 'prix32' => 9999]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(3800, Commande::sole()->prix32);
    }

    public function test_prix_cimenterie_manquant_sur_le_bordereau(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create(['prix42' => null]);

        $this->post('/commandes', $this->donnees($semi, Client::factory()->create()))->assertSessionHasErrors('quantite42');
        $this->assertDatabaseCount('commandes', 0);
    }

    public function test_un_type_decoche_n_est_pas_compte(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $client = Client::factory()->create();

        // Le navigateur envoie encore une quantité 42.5 alors que la case est décochée.
        $donnees = $this->donnees($semi, $client);
        unset($donnees['ciment42']);

        $this->post('/commandes', $donnees)->assertRedirect();

        $commande = Commande::sole();
        $this->assertEquals(1900000, $commande->montant_total);
        $this->assertEquals(25000, $commande->commission_totale);
        $this->assertNull($commande->quantite42);
        $this->assertNull($commande->prix42);
    }

    public function test_validation_des_champs(): void
    {
        $this->connecteAvecPeriode();

        // Champ présent mais vide (commissions affichées) : obligatoire.
        $this->post('/commandes', ['prix_commission' => ''])
            ->assertSessionHasErrors(['semi_id', 'client_id', 'prix_commission', 'ciment32']);

        $this->assertDatabaseCount('commandes', 0);
    }

    public function test_quantite_obligatoire_si_type_coche(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $client = Client::factory()->create();

        $this->post('/commandes', $this->donnees($semi, $client, ['quantite32' => null]))
            ->assertSessionHasErrors(['quantite32']);
    }

    public function test_semi_d_une_autre_periode_refuse(): void
    {
        $this->connecteAvecPeriode();
        $autreSemi = Semi::factory()->create();
        $client = Client::factory()->create();

        $this->post('/commandes', $this->donnees($autreSemi, $client))->assertSessionHasErrors('semi_id');
    }

    public function test_modification_recalcule_les_montants(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $commande = Commande::factory()->for($semi)->create();

        $this->put("/commandes/{$commande->id}", $this->donnees($semi, $commande->client, [
            'ciment42' => null, 'quantite32' => 200, 'prix_commission' => 0,
        ]))->assertRedirect(route('commandes.show', $commande));

        $commande->refresh();
        $this->assertEquals(750000, $commande->montant_total);
        $this->assertEquals(0, $commande->commission_totale);
    }

    public function test_modification_interdite_hors_periode(): void
    {
        $this->connecteAvecPeriode();
        $commande = Commande::factory()->create();

        $this->get("/commandes/{$commande->id}/edit")->assertForbidden();
        $this->delete("/commandes/{$commande->id}")->assertForbidden();
        $this->assertDatabaseHas('commandes', ['id' => $commande->id]);
    }

    public function test_consultation_d_une_autre_periode_bascule_la_periode(): void
    {
        $this->connecteAvecPeriode();
        $autrePeriode = Periode::factory()->create(['mois' => 8, 'nom_mois' => 'Août']);
        $commande = Commande::factory()->for(Semi::factory()->for($autrePeriode))->create();

        $this->get("/commandes/{$commande->id}")
            ->assertOk()
            ->assertSessionHas('periode_id', $autrePeriode->id);
    }

    public function test_suppression_supprime_aussi_les_paiements(): void
    {
        $this->connecteAvecPeriode();
        $commande = Commande::factory()->for(Semi::factory()->for($this->periode))->create();
        Paiement::factory()->for($commande)->create();

        $this->delete("/commandes/{$commande->id}")->assertRedirect(route('commandes.index'));

        $this->assertDatabaseCount('commandes', 0);
        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_export_csv(): void
    {
        $this->connecteAvecPeriode();
        Commande::factory()->for(Semi::factory()->for($this->periode))->create();

        $reponse = $this->get('/commandes/export');

        $reponse->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Montant total', $reponse->streamedContent());
    }

    public function test_statuts(): void
    {
        $commande = Commande::factory()->create(['montant_total' => 1000]);
        $this->assertSame(Commande::STATUT_IMPAYEE, $commande->statut);

        Paiement::factory()->for($commande)->create(['montant_paye' => 400]);
        $this->assertSame(Commande::STATUT_PARTIELLE, $commande->fresh()->statut);

        Paiement::factory()->for($commande)->create(['montant_paye' => 600]);
        $this->assertSame(Commande::STATUT_PAYEE, $commande->fresh()->statut);
    }
}
