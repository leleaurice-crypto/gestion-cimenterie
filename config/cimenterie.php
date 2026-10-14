<?php

return [

    // Nom de la cimenterie, repris en titre du rapport mensuel des ventes.
    'nom' => env('CIMENTERIE_NOM', 'SINAFCIM'),

    // Destination proposée par défaut pour un nouveau bordereau.
    'destination' => env('CIMENTERIE_DESTINATION', 'BAFOUSSAM'),

    // Prix cimenterie d'un sac proposés par défaut (FCFA), avant toute saisie.
    'prix' => [
        '32' => 3750,
        '42' => 4550,
    ],

    // Un sac pèse 50 kg : 20 sacs font une tonne.
    'sacs_par_tonne' => 20,

];
