<?php

namespace App\Http\Controllers;

use App\Models\Periode;

abstract class Controller
{
    /**
     * Période de travail choisie (posée par le middleware « periode »).
     */
    protected function periode(): Periode
    {
        return request()->attributes->get('periode');
    }
}
