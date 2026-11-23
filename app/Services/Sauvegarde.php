<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Sauvegarde complète des données (tous les commerciaux) dans un classeur Excel :
 * une feuille par rubrique. Une sauvegarde automatique est faite chaque mois.
 */
class Sauvegarde
{
    public const DOSSIER = 'sauvegardes';

    /** Rubriques sauvegardées : table => nom de la feuille. */
    private const TABLES = [
        'users' => 'Comptes',
        'periodes' => 'Périodes',
        'clotures' => 'Clôtures',
        'prix_cimenterie' => 'Prix cimenterie',
        'clients' => 'Clients',
        'semis' => 'Bordereaux',
        'commandes' => 'Commandes',
        'paiements' => 'Paiements',
        'avances' => 'Avances',
    ];

    /** Colonnes jamais sauvegardées. */
    private const EXCLUES = ['password', 'remember_token'];

    /**
     * Sauvegarde automatique du mois en cours, si elle n'existe pas encore.
     */
    public function mensuelle(): ?string
    {
        $fichier = self::DOSSIER.'/sauvegarde-'.now()->format('Y-m').'.xlsx';

        if (Storage::disk('local')->exists($fichier)) {
            return null;
        }

        return $this->creer($fichier);
    }

    /**
     * Sauvegarde faite à la demande (nom horodaté).
     */
    public function maintenant(): string
    {
        return $this->creer(self::DOSSIER.'/sauvegarde-'.now()->format('Y-m-d-His').'.xlsx');
    }

    /**
     * @return Collection<int, array{nom: string, taille: int, date: Carbon}>
     */
    public function liste(): Collection
    {
        $disque = Storage::disk('local');

        return collect($disque->files(self::DOSSIER))
            ->filter(fn ($chemin) => str_ends_with($chemin, '.xlsx'))
            ->map(fn ($chemin) => [
                'nom' => basename($chemin),
                'taille' => $disque->size($chemin),
                'date' => Carbon::createFromTimestamp($disque->lastModified($chemin))->setTimezone(config('app.timezone')),
            ])
            ->sortByDesc('date')
            ->values();
    }

    public function chemin(string $nom): ?string
    {
        $fichier = self::DOSSIER.'/'.basename($nom);

        return preg_match('/^sauvegarde-[\d-]+\.xlsx$/', basename($nom)) && Storage::disk('local')->exists($fichier)
            ? Storage::disk('local')->path($fichier)
            : null;
    }

    private function creer(string $fichier): string
    {
        $classeur = new Spreadsheet();
        $classeur->removeSheetByIndex(0);
        $classeur->getProperties()->setTitle('Sauvegarde Gestion Cimenterie du '.now()->format('d/m/Y'));

        foreach (self::TABLES as $table => $titre) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $colonnes = array_values(array_diff(Schema::getColumnListing($table), self::EXCLUES));
            $lignes = DB::table($table)->orderBy('id')->get($colonnes)
                ->map(fn ($ligne) => array_values((array) $ligne))
                ->all();

            $feuille = $classeur->createSheet();
            $feuille->setTitle($titre);
            $feuille->fromArray([$colonnes, ...$lignes], null, 'A1', true);
            $feuille->getStyle('1:1')->getFont()->setBold(true);
            $feuille->freezePane('A2');
        }

        $classeur->setActiveSheetIndex(0);

        Storage::disk('local')->makeDirectory(self::DOSSIER);
        (new Xlsx($classeur))->save(Storage::disk('local')->path($fichier));

        return basename($fichier);
    }
}
