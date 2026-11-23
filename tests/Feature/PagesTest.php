<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie que chaque écran s'affiche, avec et sans données.
 */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_vides(): void
    {
        $this->connecteAvecPeriode();

        $this->get('/')->assertRedirect('/dashboard');

        foreach (['/periodes', '/prix-cimenterie', '/dashboard', '/commandes', '/commandes/create', '/paiements', '/semis', '/semis/create', '/clients', '/clients/create', '/profil'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pages_avec_donnees(): void
    {
        $this->connecteAvecPeriode();
        $semi = Semi::factory()->for($this->periode)->create(['date_livraison' => now()->addDays(3)]);
        $commande = Commande::factory()->for($semi)->create();
        $paiement = Paiement::factory()->for($commande)->create();
        $client = $commande->client;

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Chiffre d')
            ->assertSee($client->nom)
            ->assertSee('data-chart', false);

        foreach ([
            '/commandes',
            "/commandes/{$commande->id}",
            "/commandes/{$commande->id}/edit",
            "/commandes/{$commande->id}/paiements/create",
            "/paiements/{$paiement->id}/edit",
            '/paiements',
            '/semis',
            "/semis/{$semi->id}",
            "/semis/{$semi->id}/edit",
            '/clients',
            "/clients/{$client->id}",
            "/clients/{$client->id}/edit",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_notifications_dans_la_barre_superieure(): void
    {
        $this->connecteAvecPeriode();
        Commande::factory()->for(Semi::factory()->for($this->periode))->create();

        $this->get('/dashboard')->assertSee('1 commande(s) non soldée(s)')->assertSee('1 semi(s) sans date de livraison');
    }

    public function test_page_404_personnalisee(): void
    {
        $this->connecteAvecPeriode();

        $this->get('/commandes/999999')->assertNotFound()->assertSee('Page introuvable');
    }
}
