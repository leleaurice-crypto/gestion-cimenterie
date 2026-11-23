<?php

use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\AvanceController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClotureController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\PrixCimenterieController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\SauvegardeController;
use App\Http\Controllers\SemiController;
use App\Http\Controllers\SuiviCommissionController;
use Illuminate\Support\Facades\Route;

// Authentification
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('login');
    Route::post('/connexion', [ConnexionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'actif'])->group(function () {
    Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->name('logout');

    // Comptes des commerciaux (administrateur uniquement)
    Route::resource('comptes', CompteController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('admin');

    // Sauvegardes Excel de toutes les données (administrateur uniquement)
    Route::middleware('admin')->group(function () {
        Route::get('/sauvegardes', [SauvegardeController::class, 'index'])->name('sauvegardes.index');
        Route::post('/sauvegardes', [SauvegardeController::class, 'store'])->name('sauvegardes.store');
        Route::get('/sauvegardes/{nom}', [SauvegardeController::class, 'show'])->name('sauvegardes.show');
    });

    // Profil
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/mot-de-passe', [ProfilController::class, 'updatePassword'])->name('profil.password');

    // Commissions : masquées par défaut, affichage après confirmation du mot de passe
    Route::get('/commissions/afficher', [CommissionController::class, 'create'])->name('commissions.afficher');
    Route::post('/commissions/afficher', [CommissionController::class, 'store'])->middleware('throttle:5,1')->name('commissions.deverrouiller');
    Route::post('/commissions/masquer', [CommissionController::class, 'destroy'])->name('commissions.masquer');

    // Périodes (accessibles sans période active)
    // Accueil : tableau de bord du mois actif (le mois en cours si aucun n'est choisi).
    Route::redirect('/', '/dashboard')->name('accueil');
    Route::get('/periodes', [PeriodeController::class, 'index'])->name('periodes.index');
    Route::post('/periodes/choisir', [PeriodeController::class, 'choisir'])->name('periodes.choisir');
    Route::post('/periodes', [PeriodeController::class, 'store'])->name('periodes.store');

    // Clôture : réouverture par l'administrateur (mot de passe), nouvelle clôture d'un mois rouvert
    Route::post('/periodes/{periode}/rouvrir', [ClotureController::class, 'rouvrir'])
        ->middleware(['admin', 'throttle:5,1'])->name('periodes.rouvrir');
    Route::post('/periodes/{periode}/cloturer', [ClotureController::class, 'cloturer'])->name('periodes.cloturer');

    // Clients : référentiel commun à toutes les périodes
    Route::resource('clients', ClientController::class);

    // Prix cimenterie par type et date d'application (base du calcul des commissions)
    Route::resource('prix-cimenterie', PrixCimenterieController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['prix-cimenterie' => 'prixCimenterie']);

    // Avances de paiement (rattachées au client, toutes périodes confondues)
    Route::get('/avances', [AvanceController::class, 'index'])->name('avances.index');
    Route::get('/clients/{client}/avances/create', [AvanceController::class, 'create'])->name('avances.create');
    Route::post('/clients/{client}/avances', [AvanceController::class, 'store'])->name('avances.store');
    Route::get('/avances/{avance}/edit', [AvanceController::class, 'edit'])->name('avances.edit');
    Route::put('/avances/{avance}', [AvanceController::class, 'update'])->name('avances.update');
    Route::delete('/avances/{avance}', [AvanceController::class, 'destroy'])->name('avances.destroy');

    // Écrans liés à la période active
    Route::middleware('periode')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('semis', SemiController::class);

        // Rapport mensuel des ventes pour la cimenterie (une ligne par bordereau)
        Route::get('/rapport', [RapportController::class, 'index'])->name('rapport.index');
        Route::get('/rapport/excel', [RapportController::class, 'excel'])->name('rapport.excel');
        Route::get('/rapport/imprimer', [RapportController::class, 'imprimer'])->name('rapport.imprimer');

        Route::get('/commandes/export', [CommandeController::class, 'export'])->name('commandes.export');
        Route::resource('commandes', CommandeController::class);

        Route::get('/paiements', [PaiementController::class, 'index'])->name('paiements.index');
        Route::get('/commandes/{commande}/paiements/create', [PaiementController::class, 'create'])->name('paiements.create');
        Route::post('/commandes/{commande}/paiements', [PaiementController::class, 'store'])->name('paiements.store');
        Route::post('/commandes/{commande}/prelever-avance', [AvanceController::class, 'appliquer'])->name('avances.appliquer');
        Route::get('/paiements/{paiement}/edit', [PaiementController::class, 'edit'])->name('paiements.edit');
        Route::put('/paiements/{paiement}', [PaiementController::class, 'update'])->name('paiements.update');
        Route::delete('/paiements/{paiement}', [PaiementController::class, 'destroy'])->name('paiements.destroy');

        // Suivi des commissions (confirmation du mot de passe exigée)
        Route::middleware('commissions')->group(function () {
            Route::get('/commissions', [SuiviCommissionController::class, 'index'])->name('commissions.index');
            Route::put('/commissions/paiements/{paiement}', [SuiviCommissionController::class, 'valider'])->name('commissions.valider');
            Route::delete('/commissions/paiements/{paiement}', [SuiviCommissionController::class, 'annuler'])->name('commissions.annuler');
        });
    });
});
