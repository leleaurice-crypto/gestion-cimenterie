<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrixClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_prix_du_client_enregistres_et_facultatifs(): void
    {
        $this->connecteAvecPeriode();

        $this->post('/clients', ['nom' => 'Kamga', 'telephone' => '690000000', 'quartier' => 'Akwa', 'prix32' => 4800, 'prix42' => 5200])
            ->assertRedirect(route('clients.index'));
        $this->assertDatabaseHas('clients', ['nom' => 'Kamga', 'prix32' => 4800, 'prix42' => 5200]);

        $this->post('/clients', ['nom' => 'Fotso', 'telephone' => '691111111', 'quartier' => 'Deido'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clients', ['nom' => 'Fotso', 'prix32' => null, 'prix42' => null]);

        $this->post('/clients', ['nom' => 'X', 'telephone' => '1', 'quartier' => 'Y', 'prix42' => -5])
            ->assertSessionHasErrors('prix42');
    }

    public function test_nouvelle_commande_reprend_le_prix_du_client(): void
    {
        $this->connecteAvecPeriode();
        $client = Client::factory()->create(['prix32' => 4800, 'prix42' => 5200]);

        $this->get(route('commandes.create', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('value="4800"', false)
            ->assertSee('value="5200"', false)
            ->assertSee('data-prix-clients', false);
    }
}
