<?php

use App\Services\Sauvegarde;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sauvegarde Excel mensuelle de toutes les données (storage/app/private/sauvegardes).
Artisan::command('sauvegarde:mensuelle', function (Sauvegarde $sauvegarde) {
    $nom = $sauvegarde->mensuelle();
    $this->info($nom ? "Sauvegarde créée : {$nom}" : 'La sauvegarde de ce mois existe déjà.');
})->purpose('Crée la sauvegarde Excel du mois si elle n\'existe pas encore');

Schedule::command('sauvegarde:mensuelle')->monthlyOn(1, '02:00');
