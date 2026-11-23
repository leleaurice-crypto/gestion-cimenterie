<?php

namespace Tests\Feature;

use App\Models\Cloture;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Clôture automatique : mois terminé + tout encaissé + toutes les commissions prélevées.
 */
class ClotureTest extends TestCase
{
    use RefreshDatabase;

    private Commande $commande;

    protected function setUp(): void
    {
        parent::setUp();

        // Aujourd'hui : 23 novembre 2026. Septembre est terminé.
        $this->travelTo('2026-11-23 10:00');
        $this->connecteAvecPeriode(Periode::factory()->create(['annee' => 2026, 'mois' => 9, 'nom_mois' => 'Septembre']));
        auth()->user()->update(['password' => 'secret123', 'is_admin' => true]);

        // 380 000 F, commission 5 000 F
        $this->commande = Commande::factory()->for(Semi::factory()->for($this->periode))->create();
    }

    private function solder(float $commission = 5000): Paiement
    {
        return Paiement::factory()->for($this->commande)->create(['montant_paye' => 380000, 'commission_prelevee' => $commission]);
    }

    public function test_mois_termine_et_solde_cloture_automatiquement(): void
    {
        $this->solder();

        $this->get('/dashboard')->assertOk()->assertSee('Septembre 2026 est clôturé', false);
        $this->assertDatabaseHas('clotures', ['periode_id' => $this->periode->id, 'statut' => Cloture::CLOTUREE]);
    }

    public function test_pas_de_cloture_tant_que_tout_n_est_pas_encaisse(): void
    {
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 379000, 'commission_prelevee' => 5000]);

        $this->get('/dashboard')->assertOk()->assertSee('Encaissé : 99 %');
        $this->assertDatabaseCount('clotures', 0);
    }

    public function test_pas_de_cloture_tant_que_les_commissions_ne_sont_pas_prelevees(): void
    {
        $this->solder(4000);

        $this->get('/dashboard')->assertOk()->assertSee('Commissions prélevées : 80 %');
        $this->assertDatabaseCount('clotures', 0);
    }

    public function test_pas_de_cloture_d_un_mois_en_cours(): void
    {
        // Novembre : tout est soldé, mais le mois n'est pas fini.
        $novembre = Periode::factory()->create(['annee' => 2026, 'mois' => 11, 'nom_mois' => 'Novembre']);
        $this->commande->semi->update(['periode_id' => $novembre->id]);
        $this->solder();

        $this->withSession(['periode_id' => $novembre->id])->get('/dashboard')->assertOk()->assertSee('Mois en cours');
        $this->assertDatabaseCount('clotures', 0);
    }

    public function test_mois_cloture_consultable_mais_non_modifiable(): void
    {
        $paiement = $this->solder();
        $this->get('/dashboard');

        // Consultation
        foreach (['/dashboard', '/commandes', "/commandes/{$this->commande->id}", '/paiements', '/semis', '/rapport', '/commandes/export'] as $url) {
            $this->get($url)->assertOk();
        }

        // Aucune modification
        $this->get('/commandes/create')->assertRedirect(route('dashboard'));
        $this->get("/commandes/{$this->commande->id}/edit")->assertRedirect(route('dashboard'));
        $this->get("/commandes/{$this->commande->id}/paiements/create")->assertRedirect(route('dashboard'));
        $this->put("/paiements/{$paiement->id}", ['montant_paye' => 1000, 'date_paiement' => '2026-09-10'])->assertSessionHas('error');
        $this->delete("/paiements/{$paiement->id}")->assertSessionHas('error');
        $this->delete("/commandes/{$this->commande->id}")->assertSessionHas('error');
        $this->post('/semis', ['numero' => 'X1'])->assertSessionHas('error');
        // Même les commissions (espace Privés)
        $this->afficherCommissions()->delete("/commissions/paiements/{$paiement->id}")->assertSessionHas('error');

        $this->assertEquals(380000, $paiement->fresh()->montant_paye);
        $this->assertEquals(5000, $paiement->fresh()->commission_prelevee);
        $this->assertModelExists($this->commande);
    }

    public function test_l_administrateur_rouvre_avec_son_mot_de_passe_puis_cloture_de_nouveau(): void
    {
        $paiement = $this->solder();
        $this->get('/dashboard');

        $this->post("/periodes/{$this->periode->id}/rouvrir", ['password' => 'faux'])->assertSessionHasErrors('password');
        $this->post("/periodes/{$this->periode->id}/rouvrir", ['password' => 'secret123'])->assertRedirect(route('dashboard'));

        // Rouvert : modifiable, et plus clôturé automatiquement.
        $this->put("/paiements/{$paiement->id}", ['montant_paye' => 380000, 'commission_prelevee' => 5000, 'date_paiement' => '2026-09-12'])
            ->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertSee('Mois rouvert')->assertSee('Clôturer de nouveau');
        $this->assertDatabaseHas('clotures', ['periode_id' => $this->periode->id, 'statut' => Cloture::ROUVERTE]);

        $this->post("/periodes/{$this->periode->id}/cloturer")->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('clotures', ['periode_id' => $this->periode->id, 'statut' => Cloture::CLOTUREE]);
    }

    public function test_seul_l_administrateur_rouvre(): void
    {
        $this->solder();
        $this->get('/dashboard');
        auth()->user()->update(['is_admin' => false]);

        $this->post("/periodes/{$this->periode->id}/rouvrir", ['password' => 'secret123'])->assertForbidden();
        $this->get('/dashboard')->assertDontSee('Rouvrir le mois');
    }

    public function test_la_cloture_est_propre_a_chaque_commercial(): void
    {
        $this->solder();
        $this->get('/dashboard');

        $this->actingAs(User::factory()->create(['voit_commissions' => true]));
        $this->get('/dashboard')->assertOk()->assertDontSee('est clôturé');
        $this->get('/semis/create')->assertOk();
    }
}
