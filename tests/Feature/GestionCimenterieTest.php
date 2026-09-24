<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\Semi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionCimenterieTest extends TestCase
{
    use RefreshDatabase;

    private Periode $periode;

    private Semi $semi;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = Periode::pour(2026, 7);
        $this->semi = Semi::create(['numero' => 'LT-1', 'nom' => 'Paul', 'periode_id' => $this->periode->id]);
        $this->client = Client::create(['nom' => 'Fotso', 'telephone' => '677000000', 'quartier' => 'Tamdja']);
    }

    private function dansLaPeriode(): static
    {
        return $this->withSession(['periode_id' => $this->periode->id]);
    }

    private function commande(array $attributs = []): Commande
    {
        return Commande::create($attributs + [
            'semi_id' => $this->semi->id,
            'client_id' => $this->client->id,
            'ciment32' => true,
            'quantite32' => 100,
            'prix32' => 4700,
            'ciment42' => false,
            'prix_commission' => 100,
        ]);
    }

    public function test_les_pages_de_periode_exigent_une_periode_choisie(): void
    {
        $this->get('/dashboard')->assertRedirect(route('accueil'));
        $this->get('/commandes')->assertRedirect(route('accueil'));
    }

    public function test_l_accueil_cree_les_mois_de_l_annee_en_cours(): void
    {
        $this->get('/')->assertOk()->assertSee('Choisir une période');

        $this->assertSame(12, Periode::where('annee', now()->year)->count());
    }

    public function test_naviguer_vers_le_mois_suivant_garde_la_meme_page(): void
    {
        $this->dansLaPeriode()
            ->get(route('periodes.naviguer', [Periode::pour(2026, 12), 'suivante', 'retour' => 'commandes.index']))
            ->assertRedirect(route('commandes.index'));

        $janvier = Periode::where(['annee' => 2027, 'mois' => 1])->firstOrFail();
        $this->assertSame($janvier->id, session('periode_id'));
    }

    public function test_toutes_les_pages_s_affichent(): void
    {
        $commande = $this->commande();
        $paiement = $commande->paiements()->create(['montant_paye' => 1000, 'commission_prelevee' => 0, 'date_paiement' => '2026-07-10']);

        $pages = [
            '/', '/dashboard', '/semis', '/semis/create', "/semis/{$this->semi->id}", "/semis/{$this->semi->id}/edit",
            '/commandes', '/commandes/create', "/commandes/{$commande->id}", "/commandes/{$commande->id}/edit",
            '/paiements', "/commandes/{$commande->id}/paiements/create", "/paiements/{$paiement->id}/edit",
            '/clients', '/clients/create', "/clients/{$this->client->id}", "/clients/{$this->client->id}/edit",
        ];

        foreach ($pages as $page) {
            $this->dansLaPeriode()->get($page)->assertOk();
        }
    }

    public function test_le_montant_et_la_commission_sont_calcules_automatiquement(): void
    {
        $this->dansLaPeriode()->post('/commandes', [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '1', 'quantite32' => 100, 'prix32' => 4700,
            'ciment42' => '1', 'quantite42' => 50, 'prix42' => 5500,
            'prix_commission' => 100,
        ])->assertSessionHasNoErrors();

        $commande = Commande::firstOrFail();
        $this->assertEquals(100 * 4700 + 50 * 5500, $commande->montant_total);
        $this->assertEquals(150 * 100, $commande->commission_totale);
    }

    public function test_un_type_de_ciment_decoche_n_entre_pas_dans_les_calculs(): void
    {
        // Avant : la commission comptait les sacs 42.5 même quand le type était décoché
        $commande = $this->commande();

        $this->dansLaPeriode()->put("/commandes/{$commande->id}", [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '1', 'quantite32' => 100, 'prix32' => 4700,
            'ciment42' => '0', 'quantite42' => 80, 'prix42' => 5500,
            'prix_commission' => 100,
        ])->assertSessionHasNoErrors();

        $commande->refresh();
        $this->assertEquals(470000, $commande->montant_total);
        $this->assertEquals(10000, $commande->commission_totale);
        $this->assertNull($commande->quantite42);
    }

    public function test_une_commande_sans_type_de_ciment_est_refusee(): void
    {
        $this->dansLaPeriode()->post('/commandes', [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '0',
            'ciment42' => '0',
            'prix_commission' => 100,
        ])->assertSessionHasErrors('ciment32');

        $this->assertSame(0, Commande::count());
    }

    public function test_un_semi_d_une_autre_periode_est_refuse(): void
    {
        $autreSemi = Semi::create(['numero' => 'LT-2', 'nom' => 'Jean', 'periode_id' => Periode::pour(2026, 8)->id]);

        $this->dansLaPeriode()->post('/commandes', [
            'client_id' => $this->client->id,
            'semi_id' => $autreSemi->id,
            'ciment32' => '1', 'quantite32' => 10, 'prix32' => 4700,
            'prix_commission' => 100,
        ])->assertSessionHasErrors('semi_id');
    }

    public function test_une_commande_ne_peut_pas_valoir_moins_que_ce_qui_est_deja_paye(): void
    {
        $commande = $this->commande();
        $commande->paiements()->create(['montant_paye' => 400000, 'commission_prelevee' => 0, 'date_paiement' => '2026-07-10']);

        $this->dansLaPeriode()->put("/commandes/{$commande->id}", [
            'client_id' => $this->client->id,
            'semi_id' => $this->semi->id,
            'ciment32' => '1', 'quantite32' => 10, 'prix32' => 4700,
            'prix_commission' => 100,
        ])->assertSessionHasErrors('quantite32');
    }

    public function test_paiement_partiel_puis_complet_et_statuts(): void
    {
        $commande = $this->commande(); // 470 000 FCFA, commission 10 000

        $this->assertSame(Commande::STATUT_IMPAYEE, $commande->statut);

        $this->dansLaPeriode()->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 200000, 'commission_prelevee' => 4000, 'date_paiement' => '2026-07-10',
        ])->assertRedirect(route('commandes.show', $commande));

        $commande->refresh();
        $this->assertSame(Commande::STATUT_PARTIELLE, $commande->statut);
        $this->assertEquals(270000, $commande->reste_a_payer);
        $this->assertEquals(6000, $commande->reste_commission);
        $this->assertEquals(196000, $commande->montant_banque);

        $this->dansLaPeriode()->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 270000, 'commission_prelevee' => 6000, 'date_paiement' => '2026-07-20',
        ])->assertSessionHasNoErrors();

        $this->assertSame(Commande::STATUT_PAYEE, $commande->refresh()->statut);
    }

    public function test_un_paiement_ne_peut_pas_depasser_le_reste_ni_la_commission(): void
    {
        $commande = $this->commande();

        $this->dansLaPeriode()->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 500000, 'commission_prelevee' => 0, 'date_paiement' => '2026-07-10',
        ])->assertSessionHasErrors('montant_paye');

        $this->dansLaPeriode()->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 1000, 'commission_prelevee' => 2000, 'date_paiement' => '2026-07-10',
        ])->assertSessionHasErrors('commission_prelevee');

        $this->dansLaPeriode()->post("/commandes/{$commande->id}/paiements", [
            'montant_paye' => 100000, 'commission_prelevee' => 20000, 'date_paiement' => '2026-07-10',
        ])->assertSessionHasErrors('commission_prelevee');

        $this->assertSame(0, Paiement::count());
    }

    public function test_modifier_un_paiement_conserve_sa_date_et_accepte_son_propre_montant(): void
    {
        // Avant : le formulaire de modification ne renvoyait pas la date → erreur SQL
        $commande = $this->commande();
        $paiement = $commande->paiements()->create(['montant_paye' => 470000, 'commission_prelevee' => 10000, 'date_paiement' => '2026-07-10']);

        $this->dansLaPeriode()->put("/paiements/{$paiement->id}", [
            'montant_paye' => 470000, 'commission_prelevee' => 9000, 'date_paiement' => '2026-07-11', 'observation' => 'corrigé',
        ])->assertSessionHasNoErrors();

        $paiement->refresh();
        $this->assertEquals(9000, $paiement->commission_prelevee);
        $this->assertSame('2026-07-11', $paiement->date_paiement->format('Y-m-d'));
    }

    public function test_le_tableau_de_bord_affiche_les_totaux_de_la_periode(): void
    {
        $commande = $this->commande();
        $commande->paiements()->create(['montant_paye' => 200000, 'commission_prelevee' => 4000, 'date_paiement' => '2026-07-10']);

        // Une commande d'un autre mois ne doit pas être comptée
        $autreSemi = Semi::create(['numero' => 'LT-9', 'nom' => 'X', 'periode_id' => Periode::pour(2026, 8)->id]);
        $this->commande(['semi_id' => $autreSemi->id, 'quantite32' => 999]);

        $this->dansLaPeriode()->get('/dashboard')
            ->assertOk()
            ->assertSee('Juillet 2026')
            ->assertSee('470 000 F', false)       // chiffre d'affaires
            ->assertSee('270 000 FCFA', false)    // reste à encaisser
            ->assertSee('196 000 FCFA', false);   // banque
    }

    public function test_modifier_un_client_met_bien_a_jour_le_telephone(): void
    {
        // Avant : le formulaire envoyait « numero » au lieu de « telephone »
        $this->put("/clients/{$this->client->id}", [
            'nom' => 'Fotso', 'telephone' => '699111111', 'quartier' => 'Tamdja',
        ])->assertRedirect(route('clients.index'));

        $this->assertSame('699111111', $this->client->refresh()->telephone);
    }

    public function test_un_client_avec_des_commandes_ne_peut_pas_etre_supprime(): void
    {
        $this->commande();

        $this->delete("/clients/{$this->client->id}")->assertSessionHas('error');

        $this->assertModelExists($this->client);
    }

    public function test_creer_un_client_depuis_la_commande_y_revient_avec_le_client_choisi(): void
    {
        $this->post('/clients', [
            'nom' => 'Nouveau', 'telephone' => '670000000', 'quartier' => 'Djeleng',
            'retour' => '/commandes/create?semi_id='.$this->semi->id,
        ])->assertRedirect('/commandes/create?semi_id='.$this->semi->id.'&client_id='.Client::max('id'));

        // Une adresse externe est ignorée
        $this->post('/clients', [
            'nom' => 'Autre', 'telephone' => '670000001', 'quartier' => 'Djeleng', 'retour' => 'https://exemple.com',
        ])->assertRedirect(route('clients.index'));
    }
}
