<?php

namespace App\Services;

use App\Models\Avance;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use App\Models\Versement;
use Illuminate\Support\Collection;

/**
 * Compte du commercial auprès de la cimenterie, et sa caisse.
 *
 * Règles (tout est recalculé, rien n'est saisi deux fois) :
 *  - chaque bordereau doit à la cimenterie : sacs chargés × prix cimenterie ;
 *  - un BV paie le bordereau sur lequel il est déposé ;
 *  - ce qu'un BV verse en trop devient un avoir qui paie les livraisons suivantes,
 *    dans l'ordre chronologique des bordereaux.
 */
class CompteCimenterie
{
    public const SOLDE = 'solde';
    public const PARTIEL = 'partiel';
    public const NON_SOLDE = 'non_solde';
    public const A_COMPLETER = 'a_completer';

    /** @var array{bordereaux: Collection, avoir: float, reports: list<array{numero_bv: string, montant: float}>}|null */
    private ?array $calcul = null;

    /**
     * Situation de chaque bordereau, indexée par identifiant de semi :
     * du, versements (BV propres), verse_propre, reports (avoir reçu des BV précédents),
     * excedent (part des BV propres reportée sur les livraisons suivantes), reste, statut.
     */
    public function bordereaux(): Collection
    {
        return $this->calculer()['bordereaux'];
    }

    public function pour(Semi $semi): array
    {
        return $this->bordereaux()->get($semi->id) ?? $this->situationVide();
    }

    /**
     * Avoir encore disponible chez la cimenterie (BV versés au-delà des bordereaux existants).
     */
    public function avoir(): float
    {
        return $this->calculer()['avoir'];
    }

    /**
     * Caisse du commercial : argent reçu des clients, argent versé à la cimenterie, et ce qui reste en main.
     *
     * en_main = a_verser + commission + avances (toujours vrai quand toutes les saisies sont faites).
     */
    public function caisse(): array
    {
        $commandes = Commande::with('paiements')->get();

        $encaisse = (float) Paiement::whereNull('avance_id')->sum('montant_paye') + (float) Avance::sum('montant');
        $verse = (float) Versement::sum('montant');
        $partsEncaissees = (float) $commandes->sum(fn ($c) => $c->part_cimenterie_encaissee);
        $avances = (float) Avance::with('paiements')->get()->sum(fn ($a) => $a->solde);

        $enMain = $encaisse - $verse;
        $aVerser = max(0, $partsEncaissees - $verse);

        return [
            'encaisse' => $encaisse,
            'verse' => $verse,
            'en_main' => $enMain,
            'a_verser' => $aVerser,
            'avances' => $avances,
            'commission' => $enMain - $aVerser - $avances,
            'commissions_encaissees' => (float) $commandes->sum(fn ($c) => $c->commission_encaissee),
            'reste_du' => (float) $this->bordereaux()->sum('reste'),
            'avoir' => $this->avoir(),
        ];
    }

    /**
     * Remet le calcul à zéro (après un nouvel enregistrement).
     */
    public function oublier(): void
    {
        $this->calcul = null;
    }

    private function calculer(): array
    {
        if ($this->calcul) {
            return $this->calcul;
        }

        $semis = Semi::with(['versements' => fn ($q) => $q->with('paiement.commande.client')->orderBy('date_versement')->orderBy('id')])
            ->orderByRaw('date_livraison is null')
            ->orderBy('date_livraison')
            ->orderBy('id')
            ->get();

        // Avoirs en attente, dans l'ordre où ils ont été versés en trop.
        $file = [];
        $bordereaux = collect();

        foreach ($semis as $semi) {
            $du = round((float) $semi->montant_cimenterie, 2);
            $restant = $du;
            $excedent = 0.0;

            // 1. Les BV déposés pour ce bordereau.
            foreach ($semi->versements as $versement) {
                $montant = round((float) $versement->montant, 2);
                $utilise = min($montant, $restant);
                $restant = round($restant - $utilise, 2);

                if ($montant > $utilise) {
                    $file[] = ['numero_bv' => $versement->numero_bv, 'montant' => round($montant - $utilise, 2)];
                    $excedent += $montant - $utilise;
                }
            }

            // 2. Les avoirs des BV précédents, les plus anciens d'abord.
            $reports = [];

            while ($restant > 0 && $file) {
                $utilise = min($file[0]['montant'], $restant);
                $reports[] = ['numero_bv' => $file[0]['numero_bv'], 'montant' => $utilise];
                $restant = round($restant - $utilise, 2);
                $file[0]['montant'] = round($file[0]['montant'] - $utilise, 2);

                if ($file[0]['montant'] <= 0) {
                    array_shift($file);
                }
            }

            $bordereaux->put($semi->id, [
                'du' => $du,
                'versements' => $semi->versements,
                'verse_propre' => (float) $semi->versements->sum('montant'),
                'reports' => $reports,
                'excedent' => round($excedent, 2),
                'reste' => $restant,
                'statut' => match (true) {
                    $du <= 0 => self::A_COMPLETER,
                    $restant <= 0 => self::SOLDE,
                    $restant < $du => self::PARTIEL,
                    default => self::NON_SOLDE,
                },
            ]);
        }

        return $this->calcul = [
            'bordereaux' => $bordereaux,
            'avoir' => round(array_sum(array_column($file, 'montant')), 2),
            'reports' => $file,
        ];
    }

    private function situationVide(): array
    {
        return ['du' => 0.0, 'versements' => collect(), 'verse_propre' => 0.0, 'reports' => [], 'excedent' => 0.0, 'reste' => 0.0, 'statut' => self::A_COMPLETER];
    }
}
