<?php

namespace App\Services;

use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as DateExcel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Rapport mensuel des ventes remis à la cimenterie : une ligne par bordereau (semi) du mois,
 * au nom du client titulaire du bordereau, quel que soit le client qui a reçu le ciment.
 */
class RapportMensuel
{
    /** Modèle Excel de la cimenterie (resources/), en-têtes et cadre du tableau compris. */
    private const MODELE = 'modeles/rapport-mensuel.xlsx';

    /** Première ligne du tableau et nombre de lignes prévues dans le modèle (avant les totaux). */
    private const PREMIERE_LIGNE = 9;

    private const LIGNES_MODELE = 25;

    public const MODE_ACHAT = 'CASH BANK';

    /**
     * Bordereaux de la période, dans l'ordre chronologique.
     *
     * @return Collection<int, Semi>
     */
    public function bordereaux(Periode $periode): Collection
    {
        return Semi::where('periode_id', $periode->id)
            ->with(['client', 'commandes.paiements'])
            ->orderByRaw('date_livraison is null')
            ->orderBy('date_livraison')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{sacs: int, tonnes: float, montant: float}
     */
    public function totaux(Collection $bordereaux): array
    {
        return [
            'sacs' => $bordereaux->sum(fn (Semi $semi) => $semi->sacs_charges),
            'tonnes' => $bordereaux->sum(fn (Semi $semi) => $semi->tonnes),
            'montant' => $bordereaux->sum(fn (Semi $semi) => $semi->montant_cimenterie),
        ];
    }

    public static function types(Semi $semi): string
    {
        return implode(',', array_map(fn ($type) => $type === '32' ? '32.5' : '42.5', $semi->types()));
    }

    /**
     * Prix cimenterie par type (« 3750 , 4550 ») ; « ? » tant qu'aucune commande de ce type n'est passée.
     */
    public static function prix(Semi $semi): string
    {
        return implode(' , ', array_map(function ($type) use ($semi) {
            $prix = $semi->prixCimenterie($type);

            return $prix === null ? '?' : format_nombre($prix);
        }, $semi->types()));
    }

    /**
     * N° des BV bancaires saisis sur les paiements des commandes du bordereau (« 761311, 356266 »).
     */
    public function referencesBv(Semi $semi): string
    {
        return $semi->commandes
            ->flatMap(fn ($commande) => $commande->paiements->sortBy(['date_paiement', 'id'])->pluck('numero_bv'))
            ->filter()
            ->unique()
            ->implode(', ');
    }

    public function modeAchat(Semi $semi): string
    {
        return $this->referencesBv($semi) !== '' ? self::MODE_ACHAT : '';
    }

    public function nomFichier(Periode $periode, User $user): string
    {
        return 'RAPPORT MOIS DE '.mb_strtoupper($periode->nom_mois).' '.$periode->annee.' '.mb_strtoupper($user->name).'.xlsx';
    }

    /**
     * Écrit le classeur Excel du rapport dans le fichier indiqué.
     */
    public function enregistrerExcel(string $chemin, Periode $periode, User $user, ?float $objectif = null, ?string $remarques = null): void
    {
        $bordereaux = $this->bordereaux($periode);
        $totaux = $this->totaux($bordereaux);

        // Modèle de la cimenterie (logos, couleurs, polices, cadres) : seules les valeurs sont remplies.
        $classeur = IOFactory::load(resource_path(self::MODELE));
        $classeur->getProperties()->setCreator($user->name)->setLastModifiedBy($user->name)->setTitle('Rapport des ventes '.$periode->libelle);
        $feuille = $classeur->getActiveSheet();

        // Plus de bordereaux que de lignes prévues : lignes ajoutées avant la dernière (qui ferme le cadre).
        $lignes = max(self::LIGNES_MODELE, $bordereaux->count());

        if ($lignes > self::LIGNES_MODELE) {
            $feuille->insertNewRowBefore(self::PREMIERE_LIGNE + self::LIGNES_MODELE - 1, $lignes - self::LIGNES_MODELE);
        }

        $derniere = self::PREMIERE_LIGNE + $lignes - 1;

        // En-tête
        $feuille->setCellValue('F2', DateExcel::PHPToExcel(now()->setDate($periode->annee, $periode->mois, 1)->startOfDay()));
        $feuille->setCellValue('E4', 'SUIVI DES VENTES CLIENTS POUR '.mb_strtoupper(config('cimenterie.nom')));
        $feuille->setCellValue('E6', mb_strtoupper($user->name).' - '.mb_strtoupper((string) config('cimenterie.destination')));

        // Tableau : toutes les lignes du cadre sont numérotées, comme sur le rapport papier.
        for ($ligne = self::PREMIERE_LIGNE; $ligne <= $derniere; $ligne++) {
            $feuille->setCellValue('B'.$ligne, $ligne - self::PREMIERE_LIGNE + 1);
        }

        $ligne = self::PREMIERE_LIGNE;

        foreach ($bordereaux->values() as $semi) {
            $feuille->setCellValue('C'.$ligne, $semi->client?->nom ?? 'À COMPLÉTER');
            $feuille->setCellValueExplicit('D'.$ligne, (string) $semi->client?->telephone, DataType::TYPE_STRING);

            if ($semi->date_livraison) {
                $feuille->setCellValue('E'.$ligne, DateExcel::PHPToExcel($semi->date_livraison->copy()->startOfDay()));
                $feuille->getStyle('E'.$ligne)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            }

            $feuille->setCellValueExplicit('F'.$ligne, $semi->numero, DataType::TYPE_STRING);
            $feuille->setCellValue('G'.$ligne, $semi->tonnes);
            $feuille->getStyle('G'.$ligne)->getNumberFormat()->setFormatCode(self::formatTonnes($semi->tonnes));
            $feuille->setCellValueExplicit('H'.$ligne, self::types($semi), DataType::TYPE_STRING);
            $feuille->setCellValue('I'.$ligne, mb_strtoupper((string) config('cimenterie.destination')));

            // Un seul type : prix numérique ; deux types : « 3750 , 4550 » comme dans le rapport manuel.
            $prixUnique = count($semi->types()) === 1 ? $semi->prixCimenterie($semi->types()[0]) : null;

            $prixUnique !== null
                ? $feuille->setCellValue('J'.$ligne, $prixUnique)
                : $feuille->setCellValueExplicit('J'.$ligne, str_replace("\u{202F}", '', self::prix($semi)), DataType::TYPE_STRING);

            $feuille->setCellValue('K'.$ligne, $semi->montant_cimenterie);
            $feuille->getStyle('K'.$ligne)->getNumberFormat()->setFormatCode('#,##0');
            $feuille->setCellValueExplicit('L'.$ligne, $this->referencesBv($semi), DataType::TYPE_STRING);
            $feuille->setCellValue('M'.$ligne, $this->modeAchat($semi));
            $ligne++;
        }

        // Totaux (libellés déjà dans le modèle) et remarques
        $total = $derniere + 1;
        $feuille->setCellValue('G'.$total, $totaux['sacs']);
        $feuille->setCellValue('G'.($total + 1), $totaux['tonnes']);
        $feuille->getStyle('G'.($total + 1))->getNumberFormat()->setFormatCode(self::formatTonnes($totaux['tonnes']));

        if ($objectif) {
            $feuille->setCellValue('G'.($total + 2), $objectif);
            $feuille->getStyle('G'.($total + 2))->getNumberFormat()->setFormatCode(self::formatTonnes($objectif));
            $feuille->setCellValue('G'.($total + 3), '=G'.($total + 1).'/G'.($total + 2));
        }

        $feuille->setCellValue('H'.($total + 1), (string) $remarques);

        (new Xlsx($classeur))->save($chemin);
        $classeur->disconnectWorksheets();
    }

    /**
     * « 30 tonnes », « 32,5 tonnes » : pas de décimales pour un nombre entier de tonnes.
     */
    private static function formatTonnes(float $tonnes): string
    {
        return (floor($tonnes) == $tonnes ? '#,##0' : '#,##0.0#').'" tonnes"';
    }
}
