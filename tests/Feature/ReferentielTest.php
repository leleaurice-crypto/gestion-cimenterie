<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferentielTest extends TestCase
{
    use RefreshDatabase;

    // --- Clients --------------------------------------------------------

    public function test_creation_et_modification_du_telephone_client(): void
    {
        $this->connecteAvecPeriode();

        $this->post('/clients', ['nom' => 'Awa', 'telephone' => '690000000', 'quartier' => 'Akwa'])
            ->assertRedirect(route('clients.index'));

        $client = Client::sole();

        $this->put("/clients/{$client->id}", ['nom' => 'Awa B.', 'telephone' => '677777777', 'quartier' => 'Bonapriso'])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'nom' => 'Awa B.', 'telephone' => '677777777']);
    }

    public function test_client_validation(): void
    {
        $this->connecteAvecPeriode();

        $this->post('/clients', [])->assertSessionHasErrors(['nom', 'telephone', 'quartier']);
    }

    public function test_client_avec_commandes_non_supprimable(): void
    {
        $this->connecteAvecPeriode();
        $commande = Commande::factory()->create();

        $this->delete("/clients/{$commande->client_id}")->assertSessionHas('error');
        $this->assertDatabaseHas('clients', ['id' => $commande->client_id]);
    }

    public function test_client_sans_commande_supprimable(): void
    {
        $this->connecteAvecPeriode();
        $client = Client::factory()->create();

        $this->delete("/clients/{$client->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_recherche_et_fiche_client(): void
    {
        $this->connecteAvecPeriode();
        Client::factory()->create(['nom' => 'Jean Dupont']);
        $client = Client::factory()->create(['nom' => 'Marie Ngo']);

        $this->get('/clients?q=Marie')->assertOk()->assertSee('Marie Ngo')->assertDontSee('Jean Dupont');
        $this->get("/clients/{$client->id}")->assertOk()->assertSee('Solde dû');
    }

    // --- Semis ------------------------------------------------------------

    public function test_semi_rattache_a_la_periode_active(): void
    {
        $this->connecteAvecPeriode();

        $this->post('/semis', ['numero' => 'LT-001', 'client_id' => $this->clientBordereau()->id, 'date_livraison' => '2026-07-10', 'ciment32' => '1', 'quantite32' => 600])
            ->assertRedirect(route('semis.index'));

        $this->assertDatabaseHas('semis', ['numero' => 'LT-001', 'periode_id' => $this->periode->id]);
    }

    public function test_numero_de_semi_unique(): void
    {
        $this->connecteAvecPeriode();
        Semi::factory()->create(['numero' => 'LT-001']);

        $this->post('/semis', ['numero' => 'LT-001', 'client_id' => $this->clientBordereau()->id])->assertSessionHasErrors('numero');
    }

    public function test_modification_du_semi_avec_date(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();

        $this->put("/semis/{$semi->id}", ['numero' => $semi->numero, 'client_id' => $this->clientBordereau()->id, 'date_livraison' => '2026-07-22', 'ciment42' => '1', 'quantite42' => 300])
            ->assertRedirect(route('semis.index'));

        $this->assertSame('2026-07-22', $semi->fresh()->date_livraison->format('Y-m-d'));
    }

    public function test_semi_avec_commandes_non_supprimable(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create();
        Commande::factory()->for($semi)->create();

        $this->delete("/semis/{$semi->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('semis', ['id' => $semi->id]);
    }

    // --- Périodes ---------------------------------------------------------

    public function test_l_application_s_ouvre_sur_le_tableau_de_bord_du_mois_en_cours(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertRedirect('/dashboard');

        // Aucune période choisie : le mois en cours est sélectionné (et son année créée).
        $this->get('/dashboard')->assertOk()->assertSee(Periode::MOIS[now()->month].' '.now()->year);
        $periode = Periode::where('annee', now()->year)->where('mois', now()->month)->sole();
        $this->assertSame($periode->id, session('periode_id'));
        $this->assertSame(12, Periode::where('annee', now()->year)->count());

        // Un mois choisi reste actif.
        $autre = Periode::factory()->create(['annee' => 2030, 'mois' => 1, 'nom_mois' => 'Janvier']);
        $this->post('/periodes/choisir', ['periode_id' => $autre->id]);
        $this->get('/dashboard')->assertSee('Janvier 2030');
    }

    public function test_choix_de_periode(): void
    {
        $this->actingAs(User::factory()->create());
        $periode = Periode::factory()->create();

        $this->post('/periodes/choisir', ['periode_id' => $periode->id])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('periode_id', $periode->id);

        $this->post('/periodes/choisir', ['periode_id' => 9999])->assertSessionHasErrors('periode_id');
    }

    public function test_redirection_externe_ignoree(): void
    {
        $this->actingAs(User::factory()->create());
        $periode = Periode::factory()->create();

        $this->post('/periodes/choisir', ['periode_id' => $periode->id, 'redirect' => 'https://exemple.com'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_ajout_d_une_annee_sans_doublon(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/periodes', ['annee' => 2027])->assertRedirect(route('periodes.index'));
        $this->post('/periodes', ['annee' => 2027]);

        $this->assertSame(12, Periode::where('annee', 2027)->count());
    }
}
