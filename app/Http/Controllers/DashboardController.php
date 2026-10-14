<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Semi;
use App\Services\CompteCimenterie;

class DashboardController extends Controller
{
    public function index(CompteCimenterie $compte)
    {
        $periode = $this->periodeCourante();

        $semis = Semi::where('periode_id', $periode->id)
            ->orderBy('numero')
            ->get();

        $commandes = Commande::whereIn('semi_id', $semis->pluck('id'))
            ->with(['client', 'semi', 'paiements'])
            ->get();

        // Activité
        $nombreSemis = $semis->count();
        $nombreCommandes = $commandes->count();
        $nombreClients = $commandes->pluck('client_id')->unique()->count();
        $sacs32 = $commandes->sum(fn ($c) => $c->quantite32 ?? 0);
        $sacs42 = $commandes->sum(fn ($c) => $c->quantite42 ?? 0);
        $quantiteCiment = $sacs32 + $sacs42;

        // Finances (mêmes formules que la liste des commandes)
        $chiffreAffaire = $commandes->sum('montant_total');
        $montantPaye = $commandes->sum(fn ($c) => $c->total_paye);
        $resteAPayer = $commandes->sum(fn ($c) => $c->reste_a_payer);
        $commissionTotale = $commandes->sum('commission_totale');
        $commissionEncaissee = $commandes->sum(fn ($c) => $c->commission_encaissee);
        $resteCommission = $commandes->sum(fn ($c) => $c->reste_commission);

        // Compte cimenterie des bordereaux du mois
        $situations = $semis->map(fn ($semi) => $compte->pour($semi));
        $duCimenterie = $situations->sum('du');
        $resteCimenterie = $situations->sum('reste');

        // Statuts de paiement
        $parStatut = $commandes->countBy(fn ($c) => $c->statut);
        $payees = $parStatut[Commande::STATUT_PAYEE] ?? 0;
        $partielles = $parStatut[Commande::STATUT_PARTIELLE] ?? 0;
        $impayees = $parStatut[Commande::STATUT_IMPAYEE] ?? 0;

        // Livraisons
        $livraisons = $semis->countBy(fn ($s) => $s->statut_livraison);
        $prochainesLivraisons = $semis
            ->filter(fn ($s) => $s->statut_livraison === Semi::LIVRAISON_A_VENIR)
            ->sortBy('date_livraison')
            ->take(5);

        // Listes récentes
        $commandesRecentes = $commandes->sortByDesc('created_at')->take(5);

        $paiementsRecents = Paiement::whereIn('commande_id', $commandes->pluck('id'))
            ->with('commande.client')
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        // Clients avec impayés sur la période
        $clientsImpayes = $commandes
            ->filter(fn ($c) => $c->reste_a_payer > 0)
            ->groupBy('client_id')
            ->map(fn ($liste) => [
                'client' => $liste->first()->client,
                'commandes' => $liste->count(),
                'reste' => $liste->sum(fn ($c) => $c->reste_a_payer),
            ])
            ->sortByDesc('reste')
            ->take(6)
            ->values();

        // Graphique : encaissé / reste par semi
        $graphiqueSemis = $semis
            ->map(function ($semi) use ($commandes) {
                $liste = $commandes->where('semi_id', $semi->id);

                return [
                    'semi' => $semi->numero,
                    'encaisse' => (float) $liste->sum(fn ($c) => $c->total_paye),
                    'reste' => (float) $liste->sum(fn ($c) => max(0, $c->reste_a_payer)),
                ];
            })
            ->filter(fn ($ligne) => $ligne['encaisse'] + $ligne['reste'] > 0)
            ->values();

        return view('dashboard', compact(
            'periode',
            'nombreSemis',
            'nombreCommandes',
            'nombreClients',
            'quantiteCiment',
            'sacs32',
            'sacs42',
            'chiffreAffaire',
            'montantPaye',
            'resteAPayer',
            'commissionTotale',
            'commissionEncaissee',
            'resteCommission',
            'duCimenterie',
            'resteCimenterie',
            'payees',
            'partielles',
            'impayees',
            'livraisons',
            'prochainesLivraisons',
            'commandesRecentes',
            'paiementsRecents',
            'clientsImpayes',
            'graphiqueSemis'
        ));
    }
}
