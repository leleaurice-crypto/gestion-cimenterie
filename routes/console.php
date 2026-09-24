<?php

use App\Models\Commande;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('commandes:recalculer {--simuler : Affiche les écarts sans rien modifier}', function () {
    $corrigees = 0;

    Commande::with(['client', 'paiements'])->orderBy('id')->each(function (Commande $commande) use (&$corrigees) {
        $avant = [(float) $commande->montant_total, (float) $commande->commission_totale];

        $commande->recalculer();
        $apres = [(float) $commande->montant_total, (float) $commande->commission_totale];

        if ($avant === $apres) {
            return;
        }

        $corrigees++;
        $this->line(sprintf(
            'Commande n°%d (%s) : montant %s → %s, commission %s → %s',
            $commande->id,
            $commande->client->nom,
            number_format($avant[0], 0, ',', ' '),
            number_format($apres[0], 0, ',', ' '),
            number_format($avant[1], 0, ',', ' '),
            number_format($apres[1], 0, ',', ' '),
        ));

        if ($commande->total_paye > $apres[0]) {
            $this->warn('  ⚠ Le client a déjà payé plus que le nouveau montant : vérifiez cette commande.');
        }

        if (! $this->option('simuler')) {
            $commande->saveQuietly();
        }
    });

    $this->info($corrigees
        ? ($this->option('simuler') ? "$corrigees commande(s) seraient corrigées." : "$corrigees commande(s) corrigée(s).")
        : 'Toutes les commandes sont déjà justes.');
})->purpose('Recalcule le montant et la commission de toutes les commandes');
