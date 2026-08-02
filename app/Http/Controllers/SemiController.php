<?php

namespace App\Http\Controllers;

use App\Models\Semi;
use App\Models\Periode;
use Illuminate\Http\Request;

class SemiController extends Controller
{
public function index()
{
    $periodeId = session('periode_id');

    $semis = Semi::where('periode_id', $periodeId)
        ->with('commandes.client')
        ->get();

    return view('semis.index', compact('semis'));
}


    public function create()
    {
        $periodes = Periode::orderBy('annee')
            ->orderBy('mois')
            ->get();

        return view('semis.create', compact('periodes'));
    }

    public function store(Request $request)
    {

        Semi::create([

            'numero' => $request->numero,

            'nom' => $request->nom,

            'date_livraison' => $request->date_livraison,

            'periode_id' => session('periode_id')

        ]);

        return redirect('/semis');
    }
    public function edit(Semi $semi)
    {
        return view('semis.edit', compact('semi'));
    }
    public function update(Request $request, Semi $semi)
    {
        $semi->update([

            'numero' => $request->numero,

            'nom' => $request->nom

        ]);


        return redirect('/semis');
    }   
    public function destroy(Semi $semi)
    {
        $semi->delete();

        return redirect('/semis');
    }
    public function show(Semi $semi)
    {
        $semi->load([
            'commandes.client'
        ]);


        return view('semis.show', compact('semi'));
    }
}