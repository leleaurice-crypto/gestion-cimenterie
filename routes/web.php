<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\SemiController;
use Illuminate\Support\Facades\Route;

// Choix de la période de travail (accessible sans période active)
Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::post('/periodes/annee', [PeriodeController::class, 'ajouterAnnee'])->name('periodes.annee');
Route::get('/periodes/{periode}/choisir', [PeriodeController::class, 'choisir'])->name('periodes.choisir');
Route::get('/periodes/{periode}/{sens}', [PeriodeController::class, 'naviguer'])
    ->whereIn('sens', ['precedente', 'suivante'])
    ->name('periodes.naviguer');

// Les clients sont communs à toutes les périodes
Route::resource('clients', ClientController::class);

// Tout le reste se fait dans une période précise
Route::middleware('periode')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('semis', SemiController::class);
    Route::resource('commandes', CommandeController::class);

    Route::get('/paiements', [PaiementController::class, 'index'])->name('paiements.index');
    Route::get('/commandes/{commande}/paiements/create', [PaiementController::class, 'create'])->name('paiements.create');
    Route::post('/commandes/{commande}/paiements', [PaiementController::class, 'store'])->name('paiements.store');
    Route::get('/paiements/{paiement}/edit', [PaiementController::class, 'edit'])->name('paiements.edit');
    Route::put('/paiements/{paiement}', [PaiementController::class, 'update'])->name('paiements.update');
    Route::delete('/paiements/{paiement}', [PaiementController::class, 'destroy'])->name('paiements.destroy');
});
