<?php

namespace App\Services;

use App\Models\Periode;
use App\Models\Semi;
use App\Models\User;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as DateExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Rapport mensuel des ventes remis à la cimenterie : une ligne par bordereau (semi) du mois,
 * au nom du client titulaire du bordereau, quel que soit le client qui a reçu le ciment.
 */
class RapportMensuel
{
    private const ENTETES = [
        'B' => 'SN', 'C' => 'CLIENTS', 'D' => 'CONTACTS', 'E' => 'DATE', 'F' => 'N° DU B.L',
        'G' => 'QUANTITES', 'H' => 'TYPES', 'I' => 'DESTINATION', 'J' => 'PRIX', 'K' => 'MONTANT',
        'L' => 'N° DU BV BANCAIRE', 'M' => 'MODE ACHAT',
    ];

    public const MODE_ACHAT = 'CASH BANK';

    public function __construct(private CompteCimenterie $compte)
    {
    }

    /**
     * Bordereaux de la période, dans l'ordre chronologique.
     *
     * @return Collection<int, Semi>
     */
    public function bordereaux(Periode $periode): Collection
    {
        return Semi::where('periode_id', $periode->id)
            ->with('client')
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

    public static function prix(Semi $semi): string
    {
        return implode(' , ', array_map(fn ($type) => format_nombre($semi->{'prix'.$type}), $semi->types()));
    }

    /**
     * BV qui paient le bordereau : les siens, puis les reports d'avoir (« 761311, report 356266 »).
     */
    public function referencesBv(Semi $semi): string
    {
        $situation = $this->compte->pour($semi);

        return collect($situation['versements'])->pluck('numero_bv')
            ->merge(array_map(fn ($report) => 'report '.$report['numero_bv'], $situation['reports']))
            ->unique()
            ->implode(', ');
    }

    /**
     * Situation du bordereau auprès de la cimenterie (voir CompteCimenterie).
     */
    public function situation(Semi $semi): array
    {
        return $this->compte->pour($semi);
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

        $classeur = new Spreadsheet;
        $classeur->getProperties()->setCreator($user->name)->setTitle('Rapport des ventes '.$periode->libelle);
        $classeur->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle('RAPPORT DES VENTES');
        $feuille->setShowGridlines(false);

        foreach (['A' => 3, 'B' => 6, 'C' => 26, 'D' => 14, 'E' => 12, 'F' => 18, 'G' => 13, 'H' => 11, 'I' => 15, 'J' => 13, 'K' => 15, 'L' => 20, 'M' => 14] as $colonne => $largeur) {
            $feuille->getColumnDimension($colonne)->setWidth($largeur);
        }

        // En-tête
        $feuille->mergeCells('F2:I2');
        $feuille->setCellValue('F2', DateExcel::PHPToExcel(now()->setDate($periode->annee, $periode->mois, 1)->startOfDay()));
        $feuille->getStyle('F2')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $feuille->getStyle('F2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $feuille->mergeCells('E4:I5');
        $feuille->setCellValue('E4', 'SUIVI DES VENTES CLIENTS POUR '.mb_strtoupper(config('cimenterie.nom')));
        $feuille->mergeCells('E6:I7');
        $feuille->setCellValue('E6', mb_strtoupper($user->name).' - '.mb_strtoupper($this->destinationPrincipale($bordereaux)));
        $feuille->getStyle('E4:I7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $feuille->getStyle('E4:I5')->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM]],
        ]);

        // Tableau
        foreach (self::ENTETES as $colonne => $libelle) {
            $feuille->setCellValue($colonne.'8', $libelle);
        }

        $feuille->getStyle('B8:M8')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $feuille->getRowDimension(8)->setRowHeight(30);

        $ligne = 9;

        foreach ($bordereaux->values() as $index => $semi) {
            $feuille->setCellValue('B'.$ligne, $index + 1);
            $feuille->setCellValue('C'.$ligne, $semi->client?->nom ?? 'À COMPLÉTER');
            $feuille->setCellValueExplicit('D'.$ligne, (string) $semi->client?->telephone, DataType::TYPE_STRING);

            if ($semi->date_livraison) {
                $feuille->setCellValue('E'.$ligne, DateExcel::PHPToExcel($semi->date_livraison->copy()->startOfDay()));
            }

            $feuille->setCellValueExplicit('F'.$ligne, $semi->numero, DataType::TYPE_STRING);
            $feuille->setCellValue('G'.$ligne, $semi->tonnes);
            $feuille->getStyle('G'.$ligne)->getNumberFormat()->setFormatCode(self::formatTonnes($semi->tonnes));
            $feuille->setCellValueExplicit('H'.$ligne, self::types($semi), DataType::TYPE_STRING);
            $feuille->setCellValue('I'.$ligne, mb_strtoupper((string) $semi->destination));

            // Un seul type : prix numérique ; deux types : « 3750 , 4550 » comme dans le rapport manuel.
            count($semi->types()) === 1
                ? $feuille->setCellValue('J'.$ligne, (float) $semi->{'prix'.$semi->types()[0]})
                : $feuille->setCellValueExplicit('J'.$ligne, str_replace("\u{202F}", '', self::prix($semi)), DataType::TYPE_STRING);

            $feuille->setCellValue('K'.$ligne, $semi->montant_cimenterie);
            $feuille->setCellValueExplicit('L'.$ligne, $this->referencesBv($semi), DataType::TYPE_STRING);
            $feuille->setCellValue('M'.$ligne, $this->modeAchat($semi));
            $ligne++;
        }

        $derniere = max(9, $ligne - 1);

        $feuille->getStyle('E9:E'.$derniere)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $feuille->getStyle('J9:K'.$derniere)->getNumberFormat()->setFormatCode('#,##0');
        $feuille->getStyle('B9:M'.$derniere)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $feuille->getStyle('B9:B'.$derniere)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $feuille->getStyle('D9:J'.$derniere)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $feuille->getStyle('B8:M'.$derniere)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // Totaux et remarques
        $total = $derniere + 1;
        $synthese = [
            'TOTAL DES SACS DISTRIBUES' => $totaux['sacs'],
            'TOTAL EN TONNE' => $totaux['tonnes'],
            'OBJECTIF DE VENTE MENSUEL' => $objectif,
            'POURCENTAGE DE REALISATION DES OBJECTIFS' => $objectif ? '=G'.($total + 1).'/G'.($total + 2) : null,
        ];

        foreach (array_keys($synthese) as $i => $libelle) {
            $rang = $total + $i;
            $feuille->mergeCells("B{$rang}:F{$rang}");
            $feuille->setCellValue('B'.$rang, $libelle);

            if ($synthese[$libelle] !== null) {
                $feuille->setCellValue('G'.$rang, $synthese[$libelle]);
            }
        }

        $feuille->getStyle('G'.($total + 1))->getNumberFormat()->setFormatCode(self::formatTonnes($totaux['tonnes']));
        $feuille->getStyle('G'.($total + 2))->getNumberFormat()->setFormatCode(self::formatTonnes((float) $objectif));
        $feuille->getStyle('G'.($total + 3))->getNumberFormat()->setFormatCode('0.0%');
        $feuille->getStyle("B{$total}:G".($total + 3))->applyFromArray([
            'font' => ['bold' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $feuille->getStyle("G{$total}:G".($total + 3))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $feuille->mergeCells("H{$total}:M{$total}");
        $feuille->setCellValue('H'.$total, 'NOTES ET REMARQUES GENERALE DU MARCHE ET PRATIQUES DES CONCURRENTS:');
        $feuille->mergeCells('H'.($total + 1).':M'.($total + 3));
        $feuille->setCellValue('H'.($total + 1), (string) $remarques);
        $feuille->getStyle('H'.$total)->getFont()->setBold(true);
        $feuille->getStyle('H'.($total + 1))->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $feuille->getStyle("H{$total}:M".($total + 3))->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

        $feuille->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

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

    /**
     * Destination la plus fréquente des bordereaux du mois (affichée sous le titre).
     */
    private function destinationPrincipale(Collection $bordereaux): string
    {
        return (string) ($bordereaux->pluck('destination')->filter()->countBy()->sortDesc()->keys()->first()
            ?? config('cimenterie.destination'));
    }
}
