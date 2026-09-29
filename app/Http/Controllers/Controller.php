<?php

namespace App\Http\Controllers;

use App\Models\Periode;

abstract class Controller
{
    /**
     * Période de travail choisie (posée par le middleware « periode »).
     */
    protected function periodeCourante(): Periode
    {
        return request()->attributes->get('periodeCourante');
    }

    /**
     * Interdit d'agir sur un élément d'une autre période que la période active.
     */
    protected function verifierPeriode(int $periodeId): void
    {
        abort_unless(
            $periodeId === $this->periodeCourante()->id,
            403,
            'Cet élément appartient à une autre période. Changez de période pour le modifier.'
        );
    }
}
