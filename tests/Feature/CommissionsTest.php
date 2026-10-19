<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Commissions masquées par défaut, affichées après confirmation du mot de passe,
 * jamais imprimées.
 */
class CommissionsTest extends TestCase
{
    use RefreshDatabase;

    private Commande $commande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = \App\Models\Periode::factory()->create(['annee' => 2026, 'mois' => 7, 'nom_mois' => 'Juillet']);
        $this->actingAs(User::factory()->create(['password' => 'secret123']))
            ->withSession(['periode_id' => $this->periode->id]);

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

        return ['/dashboard', '/commandes', "/commandes/{$c}", "/commandes/{$c}/edit", '/commandes/create',
            "/commandes/{$c}/paiements/create", "/paiements/{$p}/edit", '/paiements'];
    }

    public function test_commissions_masquees_par_defaut(): void
    {
        foreach ($this->pages() as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Commission totale')
                ->assertDontSee('Commissions prélevées')
                ->assertDontSee('Montant banque')
                ->assertDontSee('name="commission_prelevee"', false)
                ->assertDontSee('Retrait commission')
                ->assertDontSee(format_fcfa(375000));
        }

        $csv = $this->get('/commandes/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Montant total', $csv);
        $this->assertStringNotContainsString('ommission', $csv);
    }

    public function test_affichage_apres_confirmation_du_mot_de_passe(): void
    {
        $retour = url("/commandes/{$this->commande->id}");

        $this->get('/commissions/afficher?retour='.urlencode($retour))->assertOk()->assertSee('Mot de passe');

        $this->post('/commissions/afficher', ['password' => 'faux', 'retour' => $retour])->assertSessionHasErrors('password');
        $this->get($retour)->assertDontSee('Commission totale');

        $this->post('/commissions/afficher', ['password' => 'secret123', 'retour' => $retour])->assertRedirect($retour);
        $this->get($retour)->assertSee('Commission totale')->assertSee('Retrait commission');
        $this->assertStringContainsString('Commission prélevée', $this->get('/commandes/export')->streamedContent());

        // Au bout de quelques minutes, elles sont de nouveau masquées.
        $this->travel(6)->minutes();
        $this->get($retour)->assertDontSee('Commission totale');
    }

    public function test_masquer_a_la_demande(): void
    {
        $this->afficherCommissions()->get('/commandes')->assertSee('Banque :');

        $this->post('/commissions/masquer', ['retour' => url('/commandes')])->assertRedirect(url('/commandes'));
        $this->get('/commandes')->assertDontSee('Banque');
    }

    public function test_les_commissions_ne_sont_jamais_imprimees(): void
    {
        $html = $this->afficherCommissions()->get("/commandes/{$this->commande->id}")->assertOk()->getContent();

        // Carte commission, colonne commission et prélèvement seul : tous marqués « no-print ».
        $this->assertMatchesRegularExpression('/<div class="card no-print">\s*<div class="card-header"><h2[^>]*><i[^>]*><\/i> Commission<\/h2>/', $html);
        $this->assertStringContainsString('<th scope="col" class="text-end no-print">Commission</th>', $html);
        $this->assertMatchesRegularExpression('/<tr class="no-print">\s*<td[^>]*>[^<]*<\/td>\s*<td[^>]*><span[^>]*>0/', $html);
    }

    public function test_modification_sans_affichage_conserve_les_commissions(): void
    {
        $c = $this->commande;

        $this->put("/commandes/{$c->id}", [
            'client_id' => $c->client_id, 'semi_id' => $c->semi_id,
            'ciment32' => '1', 'quantite32' => 200, 'prix32' => 3800,
        ])->assertSessionHasNoErrors();

        $c->refresh();
        $this->assertEquals(50, $c->prix_commission);
        $this->assertEquals(10000, $c->commission_totale);

        $paiement = Paiement::where('montant_paye', 100000)->first();
        $this->put("/paiements/{$paiement->id}", ['montant_paye' => 90000, 'date_paiement' => '2026-07-10'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(3000, $paiement->fresh()->commission_prelevee);
    }

    public function test_nouvelle_commande_sans_affichage(): void
    {
        $this->post('/commandes', [
            'client_id' => $this->commande->client_id, 'semi_id' => $this->commande->semi_id,
            'ciment32' => '1', 'quantite32' => 10, 'prix32' => 4000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(0, Commande::latest('id')->first()->commission_totale);
    }

    public function test_suivi_des_commissions_exige_le_mot_de_passe(): void
    {
        $this->get('/dashboard')->assertSee('Privés');
        // Le formulaire de commande demande toujours la commission par sac.
        $this->get('/commandes/create')->assertSee('name="prix_commission"', false);

        $this->get('/commissions')->assertRedirect(route('commissions.afficher', ['retour' => url('/commissions')]));
        $this->put('/commissions/paiements/1', ['commission_prelevee' => 10])->assertRedirect();
        $this->assertEquals(3000, Paiement::where('montant_paye', 100000)->value('commission_prelevee'));

        $this->post('/commissions/afficher', ['password' => 'secret123', 'retour' => url('/commissions')])
            ->assertRedirect(url('/commissions'));
        $this->get('/commissions')->assertOk()->assertSee('Retrait commission', false)->assertSee('Prélevée');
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
}
