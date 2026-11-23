<?php

namespace App\Providers;

use App\Models\Commande;
use App\Models\Periode;
use App\Models\Semi;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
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
        // Un seul service de clôture par requête (les clôtures lues sont gardées en mémoire).
        $this->app->scoped(\App\Services\ClotureService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('fr');
        Paginator::useBootstrapFive();

        // @commissions … @endcommissions : contenu affiché seulement dans l'espace Privés, mot de passe confirmé.
        Blade::if('commissions', fn () => commissions_affichees());

        // Période active, sélecteur de période et notifications pour le layout.
        View::composer('layouts.app', function ($view) {
            $periodeCourante = Periode::find(session('periode_id'));

            $notifications = collect();

            if ($periodeCourante) {
                $commandes = Commande::dePeriode($periodeCourante->id)
                    ->withSum('paiements as total_paiements', 'montant_paye')
                    ->get(['id', 'montant_total']);

                $impayees = $commandes
                    ->filter(fn ($c) => $c->montant_total - ($c->total_paiements ?? 0) > 0)
                    ->count();

                if ($impayees > 0) {
                    $notifications->push([
                        'icone' => 'bi-exclamation-circle',
                        'couleur' => 'danger',
                        'texte' => "{$impayees} commande(s) non soldée(s)",
                        'lien' => route('commandes.index', ['statut' => 'non-soldee']),
                    ]);
                }

                $sansDate = Semi::where('periode_id', $periodeCourante->id)->whereNull('date_livraison')->count();

                if ($sansDate > 0) {
                    $notifications->push([
                        'icone' => 'bi-calendar-x',
                        'couleur' => 'warning',
                        'texte' => "{$sansDate} semi(s) sans date de livraison",
                        'lien' => route('semis.index'),
                    ]);
                }
            }

            $view->with([
                'periodeCourante' => $periodeCourante,
                // Mois clôturé : bandeau « consultation seule »
                'clotureCourante' => $periodeCourante && auth()->check()
                    ? app(\App\Services\ClotureService::class)->cloture($periodeCourante)
                    : null,
                'periodesSelecteur' => Periode::orderByDesc('annee')->orderByDesc('mois')->get(),
                'notifications' => $notifications,
            ]);
        });
    }
}
