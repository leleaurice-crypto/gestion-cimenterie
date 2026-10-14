<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use App\Models\User;
use App\Models\Versement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Commissions masquées par défaut, affichées après confirmation du mot de passe,
 * jamais imprimées ; elles se déduisent des paiements (rien n'est saisi à la main).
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

        // 100 sacs à 3 800 (3 750 cimenterie + 50 de commission) : commission 5 000, part cimenterie 375 000.
        $this->commande = Commande::factory()->for(Semi::factory()->for($this->periode))->create();
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 100000]);
    }

    private function pages(): array
    {
        $c = $this->commande->id;
        $p = Paiement::sole()->id;

        return ['/dashboard', '/commandes', "/commandes/{$c}", "/commandes/{$c}/edit",
            "/commandes/{$c}/paiements/create", "/paiements/{$p}/edit", '/paiements'];
    }

    public function test_commissions_masquees_par_defaut(): void
    {
        foreach ($this->pages() as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Commission totale')
                ->assertDontSee('Commission encaissée')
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
        $this->get($retour)->assertSee('Commission totale')->assertSee('Part cimenterie');
        $this->assertStringContainsString('Commission encaissée', $this->get('/commandes/export')->streamedContent());

        // Au bout de quelques minutes, elles sont de nouveau masquées.
        $this->travel(6)->minutes();
        $this->get($retour)->assertDontSee('Commission totale');
    }

    public function test_masquer_a_la_demande(): void
    {
        $this->afficherCommissions()->get('/commandes')->assertSee('Cimenterie :');

        $this->post('/commissions/masquer', ['retour' => url('/commandes')])->assertRedirect(url('/commandes'));
        $this->get('/commandes')->assertDontSee('Cimenterie :');
    }

    public function test_les_commissions_ne_sont_jamais_imprimees(): void
    {
        $html = $this->afficherCommissions()->get("/commandes/{$this->commande->id}")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="card no-print">\s*<div class="card-header"><h2[^>]*><i[^>]*><\/i> Commission<\/h2>/', $html);
    }

    public function test_modification_sans_affichage_conserve_la_commission(): void
    {
        $c = $this->commande;

        $this->put("/commandes/{$c->id}", [
            'client_id' => $c->client_id, 'semi_id' => $c->semi_id,
            'ciment32' => '1', 'quantite32' => 200,
        ])->assertSessionHasNoErrors();

        $c->refresh();
        $this->assertEquals(50, $c->prix_commission);
        $this->assertEquals(3800, $c->prix32);
        $this->assertEquals(10000, $c->commission_totale);
    }

    public function test_nouvelle_commande_sans_commission_vendue_au_prix_cimenterie(): void
    {
        $this->post('/commandes', [
            'client_id' => $this->commande->client_id, 'semi_id' => $this->commande->semi_id,
            'ciment32' => '1', 'quantite32' => 10,
        ])->assertSessionHasNoErrors();

        $commande = Commande::latest('id')->first();
        $this->assertEquals(0, $commande->commission_totale);
        $this->assertEquals(3750, $commande->prix32);
    }

    public function test_prives_exige_le_mot_de_passe(): void
    {
        $this->get('/dashboard')->assertSee('Privés');
        // Le formulaire de commande demande toujours la commission par sac.
        $this->get('/commandes/create')->assertSee('name="prix_commission"', false);

        $this->get('/commissions')->assertRedirect(route('commissions.afficher', ['retour' => url('/commissions')]));

        $this->post('/commissions/afficher', ['password' => 'secret123', 'retour' => url('/commissions')])
            ->assertRedirect(url('/commissions'));
        $this->get('/commissions')->assertOk()->assertSee('Ma caisse')->assertSee('Commission encaissée');
    }

    public function test_caisse_commission_gardee_ou_laissee_a_la_cimenterie(): void
    {
        $this->afficherCommissions();
        // Le client solde : 380 000 reçus au total.
        Paiement::factory()->for($this->commande)->create(['montant_paye' => 280000]);

        // Le commercial dépose seulement la part cimenterie : il garde 5 000 de commission.
        Versement::factory()->create(['semi_id' => $this->commande->semi_id, 'montant' => 375000]);

        $this->get('/commissions')->assertOk()
            ->assertSeeInOrder(['Encaissé auprès des clients', format_fcfa(380000), 'Versé à la cimenterie', format_fcfa(375000),
                'Argent en main', format_fcfa(5000), 'dont à verser à la cimenterie', format_fcfa(0), 'dont avances des clients', format_fcfa(0), 'dont votre commission', format_fcfa(5000)]);
    }
}
