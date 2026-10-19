<?php

return [

    // Nom de la cimenterie, repris en titre du rapport mensuel des ventes.
    'nom' => env('CIMENTERIE_NOM', 'SINAFCIM'),

    // Destination des livraisons, reprise dans le rapport mensuel.
    'destination' => env('CIMENTERIE_DESTINATION', 'BAFOUSSAM'),

    // Un sac pèse 50 kg : 20 sacs font une tonne.
    'sacs_par_tonne' => 20,

];
