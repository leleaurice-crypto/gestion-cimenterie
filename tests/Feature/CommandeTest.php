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
            'prix32' => 3800,
            'ciment42' => '1',
            'quantite42' => 160,
            'prix42' => 4650,
        ], $surcharge);
    }

    public function test_creation_avec_les_deux_types_de_ciment(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $client = Client::factory()->create();

        $this->post('/commandes', $this->donnees($semi, $client))->assertRedirect();

        // 500×3800 + 160×4650 ; commission = (3800 − 3750)×500 + (4650 − 4550)×160 = 25 000 + 16 000
        $commande = Commande::sole();
        $this->assertEquals(2644000, $commande->montant_total);
        $this->assertEquals(41000, $commande->commission_totale);
        $this->assertEquals(3750, $commande->prix_cimenterie32);
        $this->assertEquals(4550, $commande->prix_cimenterie42);
        $this->assertEquals(50, $commande->commissionParSac('32'));
        $this->assertEquals(100, $commande->commissionParSac('42'));
        $this->assertTrue($commande->ciment32);
        $this->assertTrue($commande->ciment42);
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

        $this->post('/commandes', [])
            ->assertSessionHasErrors(['semi_id', 'client_id', 'ciment32']);

        $this->assertDatabaseCount('commandes', 0);
    }

    public function test_quantite_obligatoire_si_type_coche(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $client = Client::factory()->create();

        $this->post('/commandes', $this->donnees($semi, $client, ['quantite32' => null, 'prix32' => null]))
            ->assertSessionHasErrors(['quantite32', 'prix32']);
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
            'ciment42' => null, 'quantite32' => 200, 'prix32' => 3750,
        ]))->assertRedirect(route('commandes.show', $commande));

        $commande->refresh();
        $this->assertEquals(750000, $commande->montant_total);
        $this->assertEquals(0, $commande->commission_totale);
    }

    public function test_modification_sous_le_montant_deja_paye_refusee(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        $commande = Commande::factory()->for($semi)->create();
        $commande->update(['montant_total' => 500000]);
        Paiement::factory()->for($commande)->create(['montant_paye' => 400000, 'commission_prelevee' => 0]);

        // 80 × 3750 = 300 000 < 400 000 déjà payés : refusé, la commande reste inchangée.
        $this->put("/commandes/{$commande->id}", $this->donnees($semi, $commande->client, [
            'ciment42' => null, 'quantite32' => 80, 'prix32' => 3750,
        ]))->assertSessionHasErrors('montant_total');
        $this->assertEquals(500000, $commande->fresh()->montant_total);

        // 120 × 3750 = 450 000 ≥ 400 000 : accepté.
        $this->put("/commandes/{$commande->id}", $this->donnees($semi, $commande->client, [
            'ciment42' => null, 'quantite32' => 120, 'prix32' => 3750,
        ]))->assertSessionHasNoErrors();
        $this->assertEquals(450000, $commande->fresh()->montant_total);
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
