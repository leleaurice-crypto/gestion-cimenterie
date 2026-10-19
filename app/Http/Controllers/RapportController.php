<?php

namespace App\Http\Controllers;

use App\Services\RapportMensuel;
use Illuminate\Http\Request;

/**
 * Rapport mensuel des ventes remis à la cimenterie (une ligne par bordereau).
 */
class RapportController extends Controller
{
    public function index(RapportMensuel $rapport)
    {
        $bordereaux = $rapport->bordereaux($this->periodeCourante());
        $totaux = $rapport->totaux($bordereaux);

        // Prix cimenterie inconnu tant qu'aucune commande d'un type n'est passée sur le bordereau.
        $aCompleter = $bordereaux->filter(fn ($semi) => ! $semi->client || ! $semi->chargementRenseigne() || ! $semi->date_livraison
            || collect($semi->types())->contains(fn ($type) => $semi->prixCimenterie($type) === null));

        return view('rapport.index', [
            'periode' => $this->periodeCourante(),
            'bordereaux' => $bordereaux,
            'totaux' => $totaux,
            'aCompleter' => $aCompleter,
            'rapport' => $rapport,
        ]);
    }

    public function excel(Request $request, RapportMensuel $rapport)
    {
        $donnees = $request->validate([
            'objectif' => ['nullable', 'numeric', 'gt:0'],
            'remarques' => ['nullable', 'string', 'max:2000'],
        ], [
            'objectif.numeric' => 'L\'objectif doit être un nombre de tonnes.',
            'objectif.gt' => 'L\'objectif doit être supérieur à 0.',
            'remarques.max' => 'Les remarques ne doivent pas dépasser 2000 caractères.',
        ]);

        $chemin = tempnam(sys_get_temp_dir(), 'rapport');

        $rapport->enregistrerExcel(
            $chemin,
            $this->periodeCourante(),
            $request->user(),
            isset($donnees['objectif']) ? (float) $donnees['objectif'] : null,
            $donnees['remarques'] ?? null
        );

        return response()
            ->download($chemin, $rapport->nomFichier($this->periodeCourante(), $request->user()), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}
