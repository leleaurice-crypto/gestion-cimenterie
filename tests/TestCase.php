<?php

namespace Tests;

use App\Models\Client;
use App\Models\Periode;
use App\Models\PrixCimenterie;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();

        // Les sauvegardes créées pendant les tests ne vont jamais dans le vrai dossier.
        \Illuminate\Support\Facades\Storage::fake('local');
    }

    /**
     * Connecte un utilisateur et sélectionne une période de travail.
     */
    protected function connecteAvecPeriode(?Periode $periode = null): static
    {
        $this->periode = $periode ?? Periode::factory()->create(['annee' => 2026, 'mois' => 7, 'nom_mois' => 'Juillet']);

        // Compte qui voit les commissions, avec les prix cimenterie de l'exemple : 3 750 (32.5) et 4 550 (42.5).
        $this->actingAs(User::factory()->create(['voit_commissions' => true]))
            ->withSession(['periode_id' => $this->periode->id]);

        $this->prixCimenterie(3750, 4550);

        return $this;
    }

    /**
     * Prix cimenterie du commercial connecté, applicables à partir de la date donnée.
     */
    protected function prixCimenterie(float $prix32, float $prix42, string $date = '2000-01-01'): void
    {
        PrixCimenterie::create(['type' => '32', 'prix' => $prix32, 'date_application' => $date]);
        PrixCimenterie::create(['type' => '42', 'prix' => $prix42, 'date_application' => $date]);
    }

    /**
     * Commissions affichées, comme après confirmation du mot de passe.
     */
    protected function afficherCommissions(): static
    {
        return $this->withSession(['commissions.visibles_jusqua' => now()->addMinutes(5)->timestamp]);
    }

    /**
     * Client du commercial connecté, au nom duquel un bordereau (semi) est établi.
     */
    protected function clientBordereau(): Client
    {
        return Client::factory()->create();
    }
}
