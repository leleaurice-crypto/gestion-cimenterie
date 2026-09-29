<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'periode' => \App\Http\Middleware\VerifierPeriode::class,
            'commissions' => \App\Http\Middleware\ExigerCommissionsVisibles::class,
            'actif' => \App\Http\Middleware\VerifierCompteActif::class,
            'admin' => \App\Http\Middleware\ExigerAdministrateur::class,
        ]);

        // En ligne, l'hébergeur place un proxy HTTPS devant l'application :
        // on lui fait confiance pour générer des liens en https://.
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('accueil'));

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
