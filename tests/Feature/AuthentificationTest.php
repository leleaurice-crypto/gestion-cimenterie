<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthentificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_pages_exigent_une_connexion(): void
    {
        foreach (['/', '/clients', '/dashboard', '/commandes', '/paiements', '/semis'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('Connexion');
    }

    public function test_connexion_et_deconnexion(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/connexion', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('accueil'));
        $this->assertAuthenticatedAs($user);

        $this->post('/deconnexion')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_mauvais_mot_de_passe(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/connexion', ['email' => $user->email, 'password' => 'faux'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_commande_de_creation_d_utilisateur(): void
    {
        $this->artisan('utilisateur:creer', ['email' => 'admin@exemple.test', '--nom' => 'Admin', '--password' => 'motdepasse'])
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'admin@exemple.test', 'name' => 'Admin']);
    }
}
