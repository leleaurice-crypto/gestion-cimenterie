<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Espace « Privés » : suivi des commissions de la période (accessible après confirmation
 * du mot de passe). Pour chaque paiement, l'utilisateur valide la part proposée ou saisit
 * lui-même le montant de commission prélevé.
 */
class SuiviCommissionController extends Controller
{
    public function index(Request $request)
    {
        $filtre = $request->query('filtre', 'toutes');

        $commandes = Commande::dePeriode($this->periodeCourante()->id)
            ->with(['client', 'semi', 'paiements'])
            ->get()
            ->filter(fn (Commande $c) => $c->commission_totale > 0)
            ->sortByDesc('id')
            ->values();

        $paiements = Paiement::whereHas('commande.semi', fn ($q) => $q->where('periode_id', $this->periodeCourante()->id))
            ->with(['commande.client', 'commande.semi', 'commande.paiements'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get()
            ->each(fn (Paiement $p) => $p->setAttribute('commission_suggeree', $this->commissionSuggeree($p)));

        $totaux = [
            'totale' => $commandes->sum('commission_totale'),
            'prelevee' => $commandes->sum(fn ($c) => $c->commission_prelevee),
            'restante' => $commandes->sum(fn ($c) => $c->reste_commission),
            'sacs' => $commandes->sum(fn ($c) => $c->quantite_totale),
            'a_valider' => $paiements->filter(fn ($p) => $this->aValider($p))->count(),
        ];
        $totaux['pourcentage'] = self::pourcentage($totaux['prelevee'], $totaux['totale']);

        $paiements = match ($filtre) {
            'a-valider' => $paiements->filter(fn ($p) => $this->aValider($p)),
            'prelevees' => $paiements->filter(fn ($p) => (float) $p->commission_prelevee > 0),
            default => $paiements,
        };

        return view('commissions.index', compact('commandes', 'paiements', 'totaux', 'filtre'));
    }

    /**
     * Enregistre la commission prélevée sur un paiement : la part proposée (bouton « Valider »)
     * ou le montant saisi par l'utilisateur.
     */
    public function valider(Request $request, Paiement $paiement)
    {
        $paiement->load('commande.semi', 'commande.paiements');
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        if ($request->boolean('valider_proposition')) {
            $montant = $this->commissionSuggeree($paiement);
        } else {
            $montant = (float) $request->validate(
                ['commission_prelevee' => ['required', 'numeric', 'gt:0']],
                [
                    'commission_prelevee.required' => 'Saisissez le montant de la commission prélevée.',
                    'commission_prelevee.numeric' => 'Le montant de la commission doit être un nombre.',
                    'commission_prelevee.gt' => 'Le montant de la commission doit être supérieur à 0.',
                ]
            )['commission_prelevee'];
        }

        $disponible = $paiement->commande->reste_commission + $paiement->commission_prelevee;

        if ($montant <= 0 || round($montant, 2) > round((float) $disponible, 2)) {
            throw ValidationException::withMessages([
                'commission_prelevee' => $montant <= 0
                    ? 'Aucune commission à prélever sur ce paiement.'
                    : 'La commission dépasse le reste à prélever de la commande ('.format_fcfa($disponible).').',
            ]);
        }

        $paiement->update(['commission_prelevee' => $montant]);

        return back()->with('success', 'Commission de '.format_fcfa($montant).' prélevée sur le paiement du '.$paiement->date_paiement->format('d/m/Y').'.');
    }

    /**
     * Annule le prélèvement : la commission redevient à prélever.
     */
    public function annuler(Paiement $paiement)
    {
        $paiement->load('commande.semi');
        $this->verifierPeriode($paiement->commande->semi->periode_id);

        $paiement->update(['commission_prelevee' => 0]);

        return back()->with('success', 'Prélèvement annulé sur le paiement du '.$paiement->date_paiement->format('d/m/Y').'.');
    }

    public static function pourcentage($prelevee, $totale): int
    {
        return $totale > 0 ? (int) max(0, min(100, round($prelevee / $totale * 100))) : 0;
    }

    /**
     * Part de commission correspondant au paiement (au prorata du montant de la commande),
     * limitée à ce qui reste à prélever.
     */
    private function commissionSuggeree(Paiement $paiement): float
    {
        $commande = $paiement->commande;

        if ($commande->montant_total <= 0 || $commande->commission_totale <= 0) {
            return 0.0;
        }

        $part = round($paiement->montant_paye * $commande->commission_totale / $commande->montant_total);
        $disponible = $commande->reste_commission + $paiement->commission_prelevee;

        return (float) max(0, min($part, $disponible));
    }

    private function aValider(Paiement $paiement): bool
    {
        return (float) $paiement->commission_prelevee <= 0 && $paiement->commission_suggeree > 0;
    }
}
