<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Plusieurs commerciaux : chacun ne voit que ses propres ventes ;
 * l'administrateur crée et désactive les comptes.
 */
class CommerciauxTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;
    private User $bruno;
    private Commande $commandeAlice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = Periode::factory()->create(['annee' => 2026, 'mois' => 7, 'nom_mois' => 'Juillet']);
        $this->alice = User::factory()->create(['name' => 'Alice', 'is_admin' => true]);
        $this->bruno = User::factory()->create(['name' => 'Bruno']);

        // Données d'Alice
        $this->actingAs($this->alice);
        $semi = Semi::factory()->for($this->periode)->create(['numero' => 'LT-001']);
        $client = Client::factory()->create(['nom' => 'Client Alice']);
        $this->commandeAlice = Commande::factory()->for($semi)->for($client)->create();
        Paiement::factory()->for($this->commandeAlice)->create(['montant_paye' => 12345]);
    }

    private function enTantQue(User $user): static
    {
        return $this->actingAs($user)->withSession(['periode_id' => $this->periode->id]);
    }

    public function test_un_commercial_ne_voit_pas_les_ventes_des_autres(): void
    {
        $this->enTantQue($this->bruno);

        $this->get('/clients')->assertOk()->assertDontSee('Client Alice');
        $this->get('/commandes')->assertOk()->assertDontSee('Client Alice');
        $this->get('/semis')->assertOk()->assertDontSee('LT-001');
        $this->get('/paiements')->assertOk()->assertDontSee(format_fcfa(12345));
        $this->get('/dashboard')->assertOk()->assertDontSee('Client Alice');

        // Accès direct par l'adresse : introuvable.
        $c = $this->commandeAlice;
        $this->get("/commandes/{$c->id}")->assertNotFound();
        $this->get("/clients/{$c->client_id}")->assertNotFound();
        $this->get("/semis/{$c->semi_id}")->assertNotFound();
        $this->delete("/commandes/{$c->id}")->assertNotFound();
        $this->assertSame(1, Commande::withoutGlobalScopes()->count());

        // Impossible de commander sur le client ou le semi d'Alice.
        $this->post('/commandes', [
            'semi_id' => $c->semi_id, 'client_id' => $c->client_id,
            'ciment32' => '1', 'quantite32' => 1, 'prix32' => 1, 'prix_commission' => 0,
        ])->assertSessionHasErrors(['semi_id', 'client_id']);

        // Alice, elle, voit ses données.
        $this->enTantQue($this->alice)->get('/commandes')->assertSee('Client Alice');
    }

    public function test_les_donnees_creees_appartiennent_au_commercial_connecte(): void
    {
        $this->enTantQue($this->bruno);

        $this->post('/clients', ['nom' => 'Client Bruno', 'telephone' => '600', 'quartier' => 'Tamdja']);
        // Même numéro de semi qu'Alice : autorisé, car propre à chaque commercial.
        $this->post('/semis', ['numero' => 'LT-001', 'client_id' => Client::where('nom', 'Client Bruno')->value('id'), 'prix32' => 3750, 'ciment32' => '1', 'quantite32' => 100])
            ->assertSessionHasNoErrors();

        $this->assertSame($this->bruno->id, Client::withoutGlobalScopes()->where('nom', 'Client Bruno')->value('user_id'));
        $this->assertSame(2, Semi::withoutGlobalScopes()->where('numero', 'LT-001')->count());

        $this->enTantQue($this->alice)->get('/clients')->assertDontSee('Client Bruno');
    }

    public function test_seul_l_administrateur_gere_les_comptes(): void
    {
        $this->enTantQue($this->bruno)->get('/comptes')->assertForbidden();
        $this->get('/dashboard')->assertDontSee('href="'.route('comptes.index').'"', false);

        $this->enTantQue($this->alice)->get('/comptes')->assertOk()->assertSee('Bruno');

        $this->post('/comptes', [
            'name' => 'Carine', 'email' => 'carine@exemple.test',
            'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1', 'actif' => '1',
        ])->assertRedirect(route('comptes.index'));

        $carine = User::where('email', 'carine@exemple.test')->sole();
        $this->assertTrue($carine->actif);
        $this->assertFalse($carine->is_admin);
    }

    public function test_nouveau_commercial_se_connecte_et_part_de_zero(): void
    {
        $this->enTantQue($this->alice)->post('/comptes', [
            'name' => 'Carine', 'email' => 'carine@exemple.test',
            'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1', 'actif' => '1',
        ]);
        $this->post('/deconnexion');

        $this->post('/connexion', ['email' => 'carine@exemple.test', 'password' => 'motdepasse1'])
            ->assertRedirect(route('accueil'));
        $this->withSession(['periode_id' => $this->periode->id])
            ->get('/commandes')->assertOk()->assertSee('Aucune commande sur cette période');
    }

    public function test_compte_desactive(): void
    {
        $this->enTantQue($this->alice)->put("/comptes/{$this->bruno->id}", [
            'name' => 'Bruno', 'email' => $this->bruno->email,
        ])->assertRedirect(route('comptes.index'));
        $this->assertFalse($this->bruno->fresh()->actif);

        // Déjà connecté : déconnecté à la requête suivante.
        $this->enTantQue($this->bruno->fresh())->get('/dashboard')->assertRedirect(route('login'));

        // Nouvelle connexion refusée.
        $this->bruno->update(['password' => 'secret123']);
        $this->post('/connexion', ['email' => $this->bruno->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_l_administrateur_ne_peut_pas_se_desactiver(): void
    {
        $this->enTantQue($this->alice)->put("/comptes/{$this->alice->id}", [
            'name' => 'Alice', 'email' => $this->alice->email,
        ]);

        $this->assertTrue($this->alice->fresh()->actif);
        $this->assertTrue($this->alice->fresh()->is_admin);
    }
}
