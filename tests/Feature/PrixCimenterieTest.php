<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\PrixCimenterie;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrixCimenterieTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajout_modification_et_suppression(): void
    {
        $this->connecteAvecPeriode();
        PrixCimenterie::query()->delete();

        $this->get('/prix-cimenterie')->assertOk()->assertSee('Non saisi');

        $this->post('/prix-cimenterie', ['type' => '32', 'prix' => 3750, 'date_application' => '2026-07-01'])
            ->assertRedirect(route('prix-cimenterie.index'));
        // Même type, même date : refusé.
        $this->post('/prix-cimenterie', ['type' => '32', 'prix' => 3800, 'date_application' => '2026-07-01'])
            ->assertSessionHasErrors('date_application');

        $prix = PrixCimenterie::sole();
        $this->get('/prix-cimenterie')->assertSee(format_fcfa(3750), false)->assertSee('En vigueur');

        $this->put("/prix-cimenterie/{$prix->id}", ['type' => '32', 'prix' => 3760, 'date_application' => '2026-07-01'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(3760, $prix->fresh()->prix);

        $this->delete("/prix-cimenterie/{$prix->id}")->assertRedirect();
        $this->assertDatabaseCount('prix_cimenterie', 0);
    }

    public function test_la_commande_prend_le_prix_en_vigueur_a_la_date_du_bordereau(): void
    {
        $this->connecteAvecPeriode();
        // 3 750 depuis toujours (connecteAvecPeriode), 3 800 à partir du 15 juillet.
        PrixCimenterie::create(['type' => '32', 'prix' => 3800, 'date_application' => '2026-07-15']);

        $client = Client::factory()->create();
        $avant = Semi::factory()->for($this->periode)->create(['date_livraison' => '2026-07-10']);
        $apres = Semi::factory()->for($this->periode)->create(['date_livraison' => '2026-07-20']);

        foreach ([$avant, $apres] as $semi) {
            $this->post('/commandes', [
                'client_id' => $client->id, 'semi_id' => $semi->id,
                'ciment32' => '1', 'quantite32' => 10, 'prix32' => 3900,
            ])->assertSessionHasNoErrors();
        }

        [$premiere, $seconde] = Commande::orderBy('id')->get();
        $this->assertEquals(1500, $premiere->commission_totale); // (3 900 − 3 750) × 10
        $this->assertEquals(1000, $seconde->commission_totale);  // (3 900 − 3 800) × 10

        // Le rapport mensuel reprend le prix saisi.
        $this->assertEquals(3750, $avant->fresh()->prixCimenterie('32'));
        $this->assertEquals(3800, $apres->fresh()->prixCimenterie('32'));
    }

    public function test_les_prix_sont_propres_a_chaque_commercial(): void
    {
        $this->connecteAvecPeriode();
        $prix = PrixCimenterie::first();

        $this->actingAs(User::factory()->create());
        $this->get('/prix-cimenterie')->assertOk()->assertSee('Non saisi');
        $this->get("/prix-cimenterie/{$prix->id}/edit")->assertNotFound();
    }

    public function test_l_administrateur_choisit_si_un_compte_voit_les_commissions(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'voit_commissions' => true]);
        $this->actingAs($admin);

        $this->post('/comptes', [
            'name' => 'Démo', 'email' => 'demo@example.com',
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse', 'actif' => '1',
        ])->assertRedirect(route('comptes.index'));
        $demo = User::where('email', 'demo@example.com')->sole();
        $this->assertFalse($demo->voit_commissions);

        $this->put("/comptes/{$demo->id}", [
            'name' => 'Démo', 'email' => 'demo@example.com', 'actif' => '1', 'voit_commissions' => '1',
        ])->assertRedirect(route('comptes.index'));
        $this->assertTrue($demo->fresh()->voit_commissions);

        $this->get('/comptes')->assertSee('Voit les commissions');
    }
}
