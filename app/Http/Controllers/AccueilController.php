<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Http\Request;

class AccueilController extends Controller
{
    public function index()
    {
        $periodes = Periode::orderBy('annee')
            ->orderBy('mois')
            ->get()
            ->groupBy('annee');

        return view('accueil', compact('periodes'));
    }

    public function choisirPeriode(Request $request)
    {
        session([
            'periode_id' => $request->periode_id
        ]);

        return redirect()->route('dashboard');
    }
}