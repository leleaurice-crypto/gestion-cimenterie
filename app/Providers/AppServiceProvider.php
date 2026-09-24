<?php

namespace App\Providers;

use App\Models\Periode;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // La barre de navigation affiche la période choisie, même sur
        // les pages (comme les clients) qui n'en exigent pas.
        View::composer('layouts.app', function ($view) {
            if (! $view->offsetExists('periodeActive')) {
                $view->with('periodeActive', Periode::find(session('periode_id')));
            }
        });

        // @fcfa($montant) → « 1 250 000 FCFA »
        Blade::directive('fcfa', fn ($montant) => "<?php echo number_format((float) ($montant), 0, ',', ' ').' FCFA'; ?>");
    }
}
