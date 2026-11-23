<?php

namespace App\Http\Middleware;

use App\Models\Periode;
use App\Services\ClotureService;
use Closure;
use Illuminate\Http\Request;

/**
 * Période de travail : celle choisie dans la session, sinon le mois en cours
 * (ses 12 mois sont créés au besoin), pour ouvrir directement le tableau de bord.
 */
class VerifierPeriode
{
    public function handle(Request $request, Closure $next)
    {
        $periode = Periode::find(session('periode_id')) ?? $this->moisEnCours();

        session(['periode_id' => $periode->id]);
        $request->attributes->set('periodeCourante', $periode);

        // Sauvegarde automatique du mois (une fois par mois, dès que l'administrateur utilise l'application).
        if ($request->user()?->is_admin) {
            app(\App\Services\Sauvegarde::class)->mensuelle();
        }

        // Clôture automatique des mois terminés et soldés ; un mois clôturé est en consultation seule.
        $clotures = app(ClotureService::class);
        $clotures->cloturerLesMoisTermines();

        if ($clotures->estCloturee($periode) && $this->modifie($request)) {
            $message = "{$periode->libelle} est clôturé : ses opérations sont consultables mais ne peuvent plus être modifiées.";

            if ($request->isMethod('GET')) {
                return redirect()->route('dashboard')->with('error', $message);
            }

            return back()->with('error', $message);
        }

        return $next($request);
    }

    /**
     * Requête qui crée, modifie ou supprime quelque chose (ou ouvre un formulaire pour le faire).
     */
    private function modifie(Request $request): bool
    {
        return ! $request->isMethod('GET') || $request->routeIs('*.create', '*.edit');
    }

    private function moisEnCours(): Periode
    {
        $periode = Periode::where('annee', now()->year)->where('mois', now()->month)->first();

        if (! $periode) {
            Periode::creerAnnee(now()->year);
            $periode = Periode::where('annee', now()->year)->where('mois', now()->month)->firstOrFail();
        }

        return $periode;
    }
}
