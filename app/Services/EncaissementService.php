<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\Versement;
use Illuminate\Support\Facades\DB;

/**
 * Argent reçu d'un client pour sa commande, et éventuel dépôt à la banque (BV) pour la cimenterie.
 */
class EncaissementService
{
    /**
     * @param  array{montant_paye: float|string|null, date_paiement: string, observation?: string|null}  $paiement
     * @param  array{numero_bv?: string|null, montant_depose?: float|string|null}  $depot
     * @return array{excedent: float, versement: ?Versement}
     */
    public function encaisser(Commande $commande, array $paiement, array $depot = []): array
    {
        return DB::transaction(function () use ($commande, $paiement, $depot) {
            // Verrouille la commande pour éviter deux paiements simultanés qui dépasseraient le reste.
            $commande = Commande::lockForUpdate()->with('paiements')->findOrFail($commande->id);

            // Le montant n'est pas plafonné : l'excédent devient une avance du client.
            $verse = round((float) ($paiement['montant_paye'] ?? 0), 2);
            $reste = max(0, round((float) $commande->reste_a_payer, 2));
            $pourCommande = min($verse, $reste);
            $excedent = round($verse - $pourCommande, 2);
            $observation = $paiement['observation'] ?? null;

            $enregistre = $pourCommande > 0
                ? $commande->paiements()->create([
                    'montant_paye' => $pourCommande,
                    'date_paiement' => $paiement['date_paiement'],
                    'observation' => $observation,
                ])
                : null;

            if ($excedent > 0) {
                $commande->client->avances()->create([
                    'montant' => $excedent,
                    'date_avance' => $paiement['date_paiement'],
                    'observation' => trim('Excédent du paiement sur la commande n° '.$commande->id.'. '.$observation),
                ]);
            }

            $versement = null;

            if (! empty($depot['numero_bv'])) {
                $versement = Versement::create([
                    'semi_id' => $commande->semi_id,
                    'paiement_id' => $enregistre?->id,
                    'numero_bv' => $depot['numero_bv'],
                    'date_versement' => $paiement['date_paiement'],
                    'montant' => $depot['montant_depose'],
                    'observation' => 'Versement de '.$commande->client->nom.' (commande n° '.$commande->id.')',
                ]);
            }

            return ['excedent' => $excedent, 'versement' => $versement];
        });
    }
}
