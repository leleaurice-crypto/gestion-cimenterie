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

if (! function_exists('voit_commissions')) {
    /**
     * Le compte connecté voit-il les commissions ? (case cochée par l'administrateur sur le compte ;
     * un compte de démonstration ne les voit nulle part.)
     */
    function voit_commissions(): bool
    {
        return (bool) auth()->user()?->voit_commissions;
    }
}

if (! function_exists('commissions_visibles')) {
    /**
     * Espace « Privés » (rapport des commissions) déverrouillé : mot de passe confirmé
     * depuis peu (voir CommissionController).
     */
    function commissions_visibles(): bool
    {
        return voit_commissions() && (int) session('commissions.visibles_jusqua', 0) > now()->timestamp;
    }
}

if (! function_exists('commissions_affichees')) {
    /**
     * Les commissions s'affichent partout (tableau de bord, commandes, paiements, exports) pour un
     * compte qui les voit, sauf dans le rapport mensuel de la cimenterie. Les reçus imprimés
     * pour les clients les masquent (classe no-print).
     */
    function commissions_affichees(): bool
    {
        return voit_commissions() && ! request()->routeIs('rapport.*');
    }
}
