<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SauvegardeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-11-23 10:00');
    }

    public function test_sauvegarde_mensuelle_automatique_pour_l_administrateur(): void
    {
        $this->connecteAvecPeriode();
        auth()->user()->update(['is_admin' => true]);
        Client::factory()->create(['nom' => 'ETS SKZ']);

        $this->get('/dashboard')->assertOk();
        Storage::disk('local')->assertExists('sauvegardes/sauvegarde-2026-11.xlsx');

        // Une seule par mois.
        $this->get('/dashboard');
        $this->assertCount(1, Storage::disk('local')->files('sauvegardes'));

        // Contenu : une feuille par rubrique, sans les mots de passe.
        $classeur = IOFactory::load(Storage::disk('local')->path('sauvegardes/sauvegarde-2026-11.xlsx'));
        $this->assertContains('Clients', $classeur->getSheetNames());
        $this->assertContains('Commandes', $classeur->getSheetNames());
        $this->assertContains('ETS SKZ', $classeur->getSheetByName('Clients')->rangeToArray('A2:Z2')[0]);
        $entetes = $classeur->getSheetByName('Comptes')->rangeToArray('A1:Z1')[0];
        $this->assertNotContains('password', $entetes);

        // Le mois suivant : nouvelle sauvegarde.
        $this->travelTo('2026-12-01 08:00');
        $this->get('/dashboard');
        Storage::disk('local')->assertExists('sauvegardes/sauvegarde-2026-12.xlsx');
    }

    public function test_page_sauvegardes_et_telechargement(): void
    {
        $this->connecteAvecPeriode();
        auth()->user()->update(['is_admin' => true]);

        $this->get('/sauvegardes')->assertOk()->assertSee('sauvegarde-2026-11.xlsx')->assertSee('Mensuelle');
        $this->post('/sauvegardes')->assertRedirect(route('sauvegardes.index'));
        $this->assertCount(2, Storage::disk('local')->files('sauvegardes'));

        $this->get('/sauvegardes/sauvegarde-2026-11.xlsx')->assertOk()->assertDownload('sauvegarde-2026-11.xlsx');
        $this->get('/sauvegardes/..%2F.env')->assertNotFound();
    }

    public function test_reservees_a_l_administrateur(): void
    {
        $this->connecteAvecPeriode();

        $this->get('/dashboard')->assertOk();
        Storage::disk('local')->assertMissing('sauvegardes/sauvegarde-2026-11.xlsx');
        $this->get('/sauvegardes')->assertForbidden();
    }

    public function test_commande_artisan(): void
    {
        User::factory()->create();

        $this->artisan('sauvegarde:mensuelle')->expectsOutputToContain('sauvegarde-2026-11.xlsx')->assertSuccessful();
        $this->artisan('sauvegarde:mensuelle')->expectsOutputToContain('existe déjà')->assertSuccessful();
    }
}
