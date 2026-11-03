<?php

if (! function_exists('format_fcfa')) {
    /**
     * Formate un montant en FCFA : 1 250 000 FCFA.
     */
    function format_fcfa($montant, bool $avecDevise = true): string
    {
        $texte = number_format((float) $montant, 0, ',', "\u{202F}");

        return $avecDevise ? $texte."\u{00A0}FCFA" : $texte;
    }
}

if (! function_exists('format_nombre')) {
    function format_nombre($nombre): string
    {
        return number_format((float) $nombre, 0, ',', "\u{202F}");
    }
}

if (! function_exists('commissions_visibles')) {
    /**
     * Les commissions sont masquées par défaut ; elles ne s'affichent qu'après une nouvelle
     * saisie du mot de passe, pour une courte durée (voir CommissionController).
     */
    function commissions_visibles(): bool
    {
        return (int) session('commissions.visibles_jusqua', 0) > now()->timestamp;
    }
}

if (! function_exists('commissions_affichees')) {
    /**
     * Les commissions (prélevées, récapitulatif) ne s'affichent que dans l'espace « Privés »,
     * une fois le mot de passe confirmé : jamais sur les autres écrans ni dans les exports.
     */
    function commissions_affichees(): bool
    {
        return commissions_visibles() && request()->routeIs('commissions.*');
    }
}
