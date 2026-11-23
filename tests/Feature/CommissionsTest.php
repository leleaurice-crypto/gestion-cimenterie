<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\PrixCimenterie;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Commissions : visibles partout pour un compte qui les voit (sauf rapport cimenterie et reçus clients),
 * invisibles pour un compte de démonstration ; rapport détaillé dans l'espace Privés (mot de passe).
 */
class CommissionsTest extends TestCase
{
    use RefreshDatabase;

    private Commande $commande;

    private User $proprietaire;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = Periode::factory()->create(['annee' => 2026, 'mois' => 7, 'nom_mois' => 'Juillet']);
        $this->proprietaire = User::factory()->create(['password' => 'secret123', 'voit_commissions' => true]);
        $this->actingAs($this->proprietaire)->withSession(['periode_id' => $this->periode->id]);
        $this->prixCimenterie(3750, 4550);

        // 100 sacs à 3 800, commission 50 / sac = 5 000 ; banque 375 000.
        $this->commande = Commande::factory()->for(Semi::factory()->for($this->periode))->create();
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 100000, 'commission_prelevee' => 3000]);
        // Prélèvement de commission seul, sans versement.
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 0, 'commission_prelevee' => 2000, 'observation' => 'Retrait commission']);
    }

    private function pages(): array
    {
        $c = $this->commande->id;
        $p = Paiement::where('montant_paye', 100000)->value('id');

        return ['/dashboard', '/commandes', "/commandes/{$c}", "/commandes/{$c}/paiements/create", "/paiements/{$p}/edit", '/paiements'];
    }

    /**
     * Compte de démonstration du même commercial : mêmes données, sans les commissions.
     */
    private function compteDemo(): User
    {
        $demo = User::factory()->create(['voit_commissions' => false]);

        foreach ([Commande::class, Paiement::class, Semi::class, \App\Models\Client::class, PrixCimenterie::class] as $modele) {
            $modele::withoutGlobalScopes()->update(['user_id' => $demo->id]);
        }

        $this->actingAs($demo);

        return $demo;
    }

    public function test_commissions_visibles_partout_pour_le_compte_qui_les_voit(): void
    {
        $this->get('/dashboard')->assertOk()->assertSee('de la commission déjà prélevée')->assertSee('Privés');
        $this->get('/commandes')->assertOk()->assertSee(format_fcfa(375000), false);
        $this->get("/commandes/{$this->commande->id}")->assertOk()->assertSee('Commission totale')->assertSee('Retrait commission');
        $this->get("/commandes/{$this->commande->id}/paiements/create")->assertOk()->assertSee('name="commission_prelevee"', false);
        $this->get('/paiements')->assertOk()->assertSee('Commissions prélevées');

        $csv = $this->get('/commandes/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Commission prélevée', $csv);
    }

    public function test_jamais_dans_le_rapport_de_la_cimenterie(): void
    {
        foreach (['/rapport', '/rapport/imprimer'] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('Commission totale')->assertDontSee('de la commission déjà prélevée')
                ->assertDontSee('Montant banque')
                ->assertDontSee(format_fcfa(5000), false);
        }
    }

    public function test_compte_de_demonstration_ne_voit_aucune_commission(): void
    {
        $this->compteDemo();

        foreach ($this->pages() as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Commission totale')->assertDontSee('de la commission déjà prélevée')
                ->assertDontSee('Commissions prélevées')
                ->assertDontSee('Montant banque')
                ->assertDontSee('name="commission_prelevee"', false)
                ->assertDontSee('Retrait commission')
                ->assertDontSee('Privés')
                ->assertDontSee(format_fcfa(375000));
        }

        $this->get('/commandes/create')->assertOk()->assertDontSee('data-tarif', false);
        $this->assertStringNotContainsString('ommission', $this->get('/commandes/export')->streamedContent());

        // L'espace Privés n'existe pas pour lui.
        $this->get('/commissions')->assertNotFound();
        $this->get('/commissions/afficher')->assertNotFound();
    }

    public function test_compte_de_demonstration_ne_modifie_pas_les_commissions(): void
    {
        $this->compteDemo();
        $paiement = Paiement::withoutGlobalScopes()->where('montant_paye', 100000)->first();

        // Même en envoyant le champ, la commission déjà prélevée est conservée.
        $this->put("/paiements/{$paiement->id}", ['montant_paye' => 90000, 'commission_prelevee' => 0, 'date_paiement' => '2026-07-10'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(3000, $paiement->fresh()->commission_prelevee);

        // Ses commandes ont quand même leur commission calculée (prix de vente − prix cimenterie).
        $this->post('/commandes', [
            'client_id' => $this->commande->client_id, 'semi_id' => $this->commande->semi_id,
            'ciment32' => '1', 'quantite32' => 10, 'prix32' => 4000,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(2500, Commande::withoutGlobalScopes()->latest('id')->first()->commission_totale);
    }

    public function test_commission_prelevee_saisie_a_chaque_paiement(): void
    {
        Paiement::where('montant_paye', 0)->delete(); // reste 2 000 de commission à prélever

        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 50000, 'commission_prelevee' => 1500, 'date_paiement' => '2026-07-12', 'numero_bv' => '761311',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('paiements', ['montant_paye' => 50000, 'commission_prelevee' => 1500, 'numero_bv' => '761311']);
        $this->assertEquals(500, $this->commande->fresh()->reste_commission);

        // Plus que la commission restante : refusé.
        $this->post("/commandes/{$this->commande->id}/paiements", [
            'montant_paye' => 10000, 'commission_prelevee' => 501, 'date_paiement' => '2026-07-13',
        ])->assertSessionHasErrors('commission_prelevee');
    }

    public function test_espace_prive_exige_le_mot_de_passe(): void
    {
        $prives = route('commissions.index');

        $this->get('/commissions')->assertRedirect(route('commissions.afficher', ['retour' => url('/commissions')]));
        $this->put('/commissions/paiements/1', ['commission_prelevee' => 10])->assertRedirect();
        $this->assertEquals(3000, Paiement::where('montant_paye', 100000)->value('commission_prelevee'));

        $this->post('/commissions/afficher', ['password' => 'faux', 'retour' => $prives])->assertSessionHasErrors('password');
        $this->post('/commissions/afficher', ['password' => 'secret123', 'retour' => $prives])->assertRedirect($prives);
        $this->get('/commissions')->assertOk()->assertSee('Commission prélevée')->assertSee('Retrait commission');

        // Au bout de quelques minutes, l'espace Privés est de nouveau verrouillé.
        $this->travel(6)->minutes();
        $this->get('/commissions')->assertRedirect();
    }

    public function test_fermer_l_espace_prive(): void
    {
        $this->afficherCommissions()->get('/commissions')->assertOk();

        $this->post('/commissions/masquer', ['retour' => url('/commandes')])->assertRedirect(url('/commandes'));
        $this->get('/commissions')->assertRedirect();
        // Les commissions restent affichées sur les autres écrans.
        $this->get('/dashboard')->assertSee('de la commission déjà prélevée');
    }

    public function test_valider_et_annuler_le_prelevement(): void
    {
        $this->afficherCommissions();
        Paiement::where('montant_paye', 0)->delete();
        // Reste 2 000 à prélever ; part de ce paiement : 50 000 × 5 000 / 380 000 ≈ 658.
        $paiement = Paiement::factory()->for($this->commande)->create(['montant_paye' => 50000, 'commission_prelevee' => 0]);

        $this->get('/commissions?filtre=a-valider')->assertOk()->assertSee('Non prélevée')->assertSee('Valider '.format_fcfa(658));

        $this->put("/commissions/paiements/{$paiement->id}", ['commission_prelevee' => 2001, 'paiement_id' => $paiement->id])
            ->assertSessionHasErrors('commission_prelevee');
        $this->assertEquals(0, $paiement->fresh()->commission_prelevee);

        // Validation de la part proposée…
        $this->put("/commissions/paiements/{$paiement->id}", ['valider_proposition' => '1'])->assertSessionHas('success');
        $this->assertEquals(658, $paiement->fresh()->commission_prelevee);
        $this->get('/commissions')->assertSee('73 %'); // (3 000 + 658) / 5 000

        // … ou montant saisi par l'utilisateur.
        $this->put("/commissions/paiements/{$paiement->id}", ['commission_prelevee' => 2000])->assertSessionHas('success');
        $this->assertEquals(2000, $paiement->fresh()->commission_prelevee);
        $this->assertEquals(0, $this->commande->fresh()->reste_commission);

        $this->delete("/commissions/paiements/{$paiement->id}")->assertSessionHas('success');
        $this->assertEquals(0, $paiement->fresh()->commission_prelevee);
        $this->assertEquals(50000, $paiement->fresh()->montant_paye);
    }

    public function test_modifier_une_commande_ne_peut_pas_descendre_sous_la_commission_prelevee(): void
    {
        // 5 000 déjà prélevés ; vendu 3 760 : commission (3 760 − 3 750) × 100 = 1 000 < 5 000.
        $this->put("/commandes/{$this->commande->id}", [
            'client_id' => $this->commande->client_id, 'semi_id' => $this->commande->semi_id,
            'ciment32' => '1', 'quantite32' => 100, 'prix32' => 3760,
        ])->assertSessionHasErrors('commission_totale');

        $this->assertEquals(5000, $this->commande->fresh()->commission_totale);
    }

    public function test_prix_cimenterie_obligatoire_et_prix_de_vente_au_moins_egal(): void
    {
        $donnees = [
            'client_id' => $this->commande->client_id, 'semi_id' => $this->commande->semi_id,
            'ciment32' => '1', 'quantite32' => 10, 'prix32' => 3700,
        ];

        // Vendu sous le prix cimenterie : refusé.
        $this->post('/commandes', $donnees)->assertSessionHasErrors('prix32');

        // Aucun prix cimenterie à la date du bordereau : refusé, avec un message clair.
        PrixCimenterie::query()->delete();
        $this->post('/commandes', ['prix32' => 3800] + $donnees)->assertSessionHasErrors('prix32');
        $this->assertSame(1, Commande::count());
    }
}
