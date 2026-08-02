<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Periode;

class PeriodeSeeder extends Seeder
{
    public function run(): void
    {

        $mois = [
            1=>'Janvier',
            2=>'Février',
            3=>'Mars',
            4=>'Avril',
            5=>'Mai',
            6=>'Juin',
            7=>'Juillet',
            8=>'Août',
            9=>'Septembre',
            10=>'Octobre',
            11=>'Novembre',
            12=>'Décembre'
        ];


        foreach($mois as $numero=>$nom){

            Periode::create([
                'annee'=>2026,
                'mois'=>$numero,
                'nom_mois'=>$nom
            ]);

        }

    }
}