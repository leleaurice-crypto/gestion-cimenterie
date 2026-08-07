<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Http\Request;

class PeriodeController extends Controller
{

    public function index()
    {
        $periodes = Periode::orderBy('annee')
            ->orderBy('mois')
            ->get();

        return view('periodes.index', compact('periodes'));
    }



    public function choisir(Periode $periode)
    {

        session([
            'periode_id' => $periode->id
        ]);


        return redirect('/dashboard');

    }

}