<?php

namespace App\Services;

use App\Models\Avance;
use App\Models\Commande;
use Illuminate\Support\Facades\DB;

class AvanceService
{
    /**
     * Prélève les avances disponibles du client de la commande pour régler son reste à payer.
     *
     * Les avances les plus anciennes sont utilisées en premier. Chaque prélèvement crée un
     * paiement ordinaire sur la commande, rattaché à l'avance : les calculs de la commande
     * (payé, reste, statut) restent donc inchangés.
     *
     * @return float Montant total prélevé.
     */
    public function appliquer(Commande $commande): float
    {
        return DB::transaction(function () use ($commande) {
            $commande = Commande::lockForUpdate()->with('paiements')->findOrFail($commande->id);
            $reste = round((float) $commande->reste_a_payer, 2);

            if ($reste <= 0) {
                return 0.0;
            }

            $avances = Avance::where('client_id', $commande->client_id)
                ->orderBy('date_avance')
                ->orderBy('id')
                ->lockForUpdate()
                ->with('paiements')
                ->get();

            $total = 0.0;

            foreach ($avances as $avance) {
                $disponible = round((float) $avance->solde, 2);

                if ($disponible <= 0) {
                    continue;
                }

                $montant = min($disponible, $reste);

                $commande->paiements()->create([
                    'avance_id' => $avance->id,
                    'montant_paye' => $montant,
                    'commission_prelevee' => 0,
                    'date_paiement' => $avance->date_avance,
                    'observation' => 'Prélevé sur l\'avance du '.$avance->date_avance->format('d/m/Y'),
                ]);

                $total += $montant;
                $reste = round($reste - $montant, 2);

                if ($reste <= 0) {
                    break;
                }
            }

            return $total;
        });
    }
}
