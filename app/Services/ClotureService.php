<?php

namespace App\Services;

use App\Models\Cloture;
use App\Models\Commande;
use App\Models\Periode;
use Illuminate\Support\Carbon;

/**
 * Clôture des mois du commercial connecté.
 *
 * Un mois se clôture automatiquement quand ses activités sont terminées :
 *  1. le mois est fini (on est après son dernier jour) ;
 *  2. tout est encaissé : chiffre d'affaires = montant encaissé ;
 *  3. toutes les commissions sont prélevées.
 * Un mois clôturé reste consultable mais plus rien n'y est modifiable.
 * Un mois rouvert par l'administrateur n'est plus clôturé automatiquement.
 */
class ClotureService
{
    /** @var array<int, ?Cloture> */
    private array $clotures = [];

    /**
     * Bilan d'un mois au regard des conditions de clôture.
     *
     * @return array{termine: bool, commandes: int, chiffre_affaires: float, encaisse: float, recouvrement: int,
     *               commission: float, prelevee: float, taux_commission: int, conditions_remplies: bool}
     */
    public function bilan(Periode $periode): array
    {
        $commandes = Commande::dePeriode($periode->id)->with('paiements')->get();

        $ca = round((float) $commandes->sum('montant_total'), 2);
        $encaisse = round((float) $commandes->sum(fn ($c) => min($c->total_paye, $c->montant_total)), 2);
        $commission = round((float) $commandes->sum('commission_totale'), 2);
        $prelevee = round((float) $commandes->sum(fn ($c) => $c->commission_prelevee), 2);
        $termine = $this->finDuMois($periode)->isPast();

        return [
            'termine' => $termine,
            'commandes' => $commandes->count(),
            'chiffre_affaires' => $ca,
            'encaisse' => $encaisse,
            'recouvrement' => $ca > 0 ? (int) min(100, floor($encaisse / $ca * 100)) : 0,
            'commission' => $commission,
            'prelevee' => $prelevee,
            'taux_commission' => $commission > 0 ? (int) min(100, floor($prelevee / $commission * 100)) : 100,
            'conditions_remplies' => $termine && $commandes->isNotEmpty() && $encaisse >= $ca && $prelevee >= $commission,
        ];
    }

    /**
     * Clé du cache : les clôtures sont propres à chaque commercial.
     */
    private function cle(Periode $periode): string
    {
        return auth()->id().'|'.$periode->id;
    }

    public function cloture(Periode $periode): ?Cloture
    {
        if (! array_key_exists($this->cle($periode), $this->clotures)) {
            $this->clotures[$this->cle($periode)] = Cloture::where('periode_id', $periode->id)->first();
        }

        return $this->clotures[$this->cle($periode)];
    }

    public function estCloturee(Periode $periode): bool
    {
        return $this->cloture($periode)?->statut === Cloture::CLOTUREE;
    }

    /**
     * Clôture les mois terminés dont toutes les activités sont soldées (sauf les mois rouverts).
     */
    public function cloturerLesMoisTermines(): void
    {
        if (! auth()->check()) {
            return;
        }

        $dejaTraitees = Cloture::pluck('periode_id');

        $periodes = Periode::whereNotIn('id', $dejaTraitees)
            ->whereHas('semis', fn ($q) => $q->whereHas('commandes'))
            ->get()
            ->filter(fn (Periode $p) => $this->finDuMois($p)->isPast());

        foreach ($periodes as $periode) {
            if ($this->bilan($periode)['conditions_remplies']) {
                $this->clotures[$this->cle($periode)] = Cloture::create([
                    'periode_id' => $periode->id,
                    'statut' => Cloture::CLOTUREE,
                    'cloturee_le' => now(),
                ]);
            }
        }
    }

    /**
     * Clôture à la demande d'un mois rouvert, si ses conditions sont de nouveau remplies.
     */
    public function cloturer(Periode $periode): bool
    {
        if (! $this->bilan($periode)['conditions_remplies']) {
            return false;
        }

        $this->clotures[$this->cle($periode)] = Cloture::updateOrCreate(
            ['periode_id' => $periode->id],
            ['statut' => Cloture::CLOTUREE, 'cloturee_le' => now()]
        );

        return true;
    }

    public function rouvrir(Periode $periode): void
    {
        $this->clotures[$this->cle($periode)] = Cloture::updateOrCreate(
            ['periode_id' => $periode->id],
            ['statut' => Cloture::ROUVERTE, 'rouverte_le' => now()]
        );
    }

    private function finDuMois(Periode $periode): Carbon
    {
        return Carbon::create($periode->annee, $periode->mois, 1)->endOfMonth();
    }
}
