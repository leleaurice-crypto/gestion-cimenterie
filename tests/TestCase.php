<?php

namespace Tests;

use App\Models\Client;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected Periode $periode;

    /**
     * Connecte un utilisateur et sélectionne une période de travail.
     */
    protected function connecteAvecPeriode(?Periode $periode = null): static
    {
        $this->periode = $periode ?? Periode::factory()->create(['annee' => 2026, 'mois' => 7, 'nom_mois' => 'Juillet']);

        return $this->actingAs(User::factory()->create())
            ->withSession(['periode_id' => $this->periode->id]);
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
