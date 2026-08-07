<?php


use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

use App\Http\Controllers\ClientController;

Route::get('/clients', [ClientController::class, 'index']);
Route::get('/clients/create', [ClientController::class, 'create']);
Route::post('/clients', [ClientController::class, 'store']);

use App\Http\Controllers\SemiController;

Route::get('/semis', [SemiController::class, 'index']);
Route::get('/semis/create', [SemiController::class, 'create']);
Route::post('/semis', [SemiController::class, 'store']);

use App\Http\Controllers\CommandeController;

Route::get('/commandes', [CommandeController::class, 'index']);
Route::get('/commandes/create', [CommandeController::class, 'create']);
Route::post('/commandes', [CommandeController::class, 'store']);

use App\Http\Controllers\PaiementController;

Route::get('/paiements/create/{commande}', [PaiementController::class, 'create']);
Route::post('/paiements', [PaiementController::class, 'store']);
Route::resource('paiements', PaiementController::class)
    ->except(['index', 'show']);

Route::get('/commandes/{commande}', [CommandeController::class, 'show']);


Route::resource('clients', ClientController::class);

Route::resource('semis', SemiController::class);

Route::resource('commandes', CommandeController::class);

use App\Http\Controllers\AccueilController;

Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::post('/periode', [AccueilController::class, 'choisirPeriode'])->name('periode.choisir');




use App\Http\Controllers\DashboardController;

Route::middleware('periode')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::resource('semis', SemiController::class);

    Route::resource('commandes', CommandeController::class);

    Route::resource('paiements', PaiementController::class);

});


Route::middleware('periode')->group(function(){


    Route::get('/dashboard',
    [DashboardController::class,'index'])
    ->name('dashboard');


    Route::resource('semis',
    SemiController::class);


    Route::resource('commandes',
    CommandeController::class);


    Route::resource('paiements',
    PaiementController::class);


});

use App\Http\Controllers\PeriodeController;


// Ces routes ne doivent PAS avoir le middleware periode

Route::get('/periodes',
    [PeriodeController::class,'index']
)->name('periodes.index');


Route::get('/periode/{periode}/choisir',
    [PeriodeController::class,'choisir']
)->name('periode.choisir');
