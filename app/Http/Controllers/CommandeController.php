<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommandeRequest;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Semi;
use App\Services\AvanceService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommandeController extends Controller
{
    public function index()
    {
        $commandes = $this->commandesDeLaPeriode();

        $totalCommandes = $commandes->count();
        $totalVentes = $commandes->sum('montant_total');
        $totalPaye = $commandes->sum(fn ($commande) => $commande->total_paye);
        $resteGlobal = $commandes->sum(fn ($commande) => $commande->reste_a_payer);
        $totalCommission = $commandes->sum('commission_totale');
        $commissionPrelevee = $commandes->sum(fn ($commande) => $commande->commission_prelevee);
        $resteCommission = $commandes->sum(fn ($commande) => $commande->reste_commission);
        // Part à verser à la banque : montant total − commissions (qui reviennent au commercial)
        $montantBanque = $totalVentes - $totalCommission;

        $semis = $commandes->pluck('semi')->unique('id')->sortBy('numero');

        return view('commandes.index', compact(
            'commandes',
            'semis',
            'totalCommandes',
            'totalVentes',
            'totalPaye',
            'resteGlobal',
            'totalCommission',
            'commissionPrelevee',
            'resteCommission',
            'montantBanque'
        ));
    }

    public function create()
    {
        $client = Client::find(request()->integer('client'));

        return view('commandes.create', $this->donneesFormulaire(new Commande([
            'semi_id' => request()->integer('semi') ?: null,
            'client_id' => $client?->id,
            // Prix de vente attribués au client, modifiables sur la commande.
            'prix32' => $client?->prix32,
            'prix42' => $client?->prix42,
        ])));
    }

    public function store(CommandeRequest $request, AvanceService $avances)
    {
        $donnees = $request->donneesCommande();
        $preleve = 0;

        $commande = DB::transaction(function () use ($donnees, $avances, &$preleve) {
            $commande = Commande::create($donnees + Commande::calculerMontants($donnees));

            // Les avances disponibles du client sont prélevées automatiquement.
            $preleve = $avances->appliquer($commande);

            return $commande;
        });

        $message = 'La commande a été enregistrée.';

        if ($preleve > 0) {
            $message .= ' '.format_fcfa($preleve).' ont été prélevés automatiquement sur l\'avance du client.';
        }

        return redirect()
            ->route('commandes.show', $commande)
            ->with('success', $message);
    }

    public function show(Commande $commande)
    {
        $commande->load(['client', 'semi.periode', 'semi.client', 'paiements' => fn ($q) => $q->with('avance')->orderBy('date_paiement')->orderBy('id')]);
        $soldeAvances = $commande->client->soldeAvances();

        // Consultation depuis la fiche client : on bascule sur la période de la commande.
        if ($commande->semi->periode_id !== $this->periodeCourante()->id) {
            session(['periode_id' => $commande->semi->periode_id]);
            session()->flash('info', 'Période de travail basculée sur '.$commande->semi->periode->libelle.'.');
        }

        return view('commandes.show', compact('commande', 'soldeAvances'));
    }

    public function edit(Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        return view('commandes.edit', $this->donneesFormulaire($commande));
    }

    public function update(CommandeRequest $request, Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        $donnees = $request->donneesCommande();

        $commande->update($donnees + Commande::calculerMontants($donnees));

        return redirect()
            ->route('commandes.show', $commande)
            ->with('success', 'La commande a été modifiée.');
    }

    public function destroy(Commande $commande)
    {
        $this->verifierPeriode($commande->semi->periode_id);

        // Les paiements liés sont supprimés en cascade (clé étrangère).
        $commande->delete();

        return redirect()
            ->route('commandes.index')
            ->with('success', 'La commande et ses paiements ont été supprimés.');
    }

    /**
     * Export CSV (compatible Excel) des commandes de la période active.
     */
    public function export(): StreamedResponse
    {
        $periode = $this->periodeCourante();
        $commandes = $this->commandesDeLaPeriode();
        $statuts = [
            Commande::STATUT_PAYEE => 'Payée',
            Commande::STATUT_PARTIELLE => 'Partielle',
            Commande::STATUT_IMPAYEE => 'Impayée',
        ];

        $fichier = 'commandes-'.$periode->annee.'-'.str_pad($periode->mois, 2, '0', STR_PAD_LEFT).'.csv';

        // Les colonnes de commission ne sont exportées que si les commissions sont affichées.
        $avecCommissions = commissions_affichees();

        return response()->streamDownload(function () use ($commandes, $statuts, $avecCommissions) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");

            fputcsv($sortie, [
                'N°', 'Date', 'Client', 'Téléphone', 'Semi',
                'Qté 32.5', 'Prix 32.5', 'Qté 42.5', 'Prix 42.5',
                'Montant total', 'Payé', 'Reste',
                ...($avecCommissions ? ['Commission', 'Commission prélevée', 'Reste commission', 'Montant banque'] : []),
                'Statut',
            ], ';');

            foreach ($commandes as $commande) {
                fputcsv($sortie, [
                    $commande->id,
                    $commande->created_at?->format('d/m/Y'),
                    $commande->client->nom,
                    $commande->client->telephone,
                    $commande->semi->numero,
                    $commande->quantite32,
                    $commande->prix32,
                    $commande->quantite42,
                    $commande->prix42,
                    $commande->montant_total,
                    $commande->total_paye,
                    $commande->reste_a_payer,
                    ...($avecCommissions ? [
                        $commande->commission_totale,
                        $commande->commission_prelevee,
                        $commande->reste_commission,
                        $commande->montant_banque,
                    ] : []),
                    $statuts[$commande->statut],
                ], ';');
            }

            fclose($sortie);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function commandesDeLaPeriode()
    {
        return Commande::dePeriode($this->periodeCourante()->id)
            ->with(['client', 'semi.client', 'paiements'])
            ->latest()
            ->get();
    }

    private function donneesFormulaire(Commande $commande): array
    {
        $semis = Semi::where('periode_id', $this->periodeCourante()->id)
            ->with(['client', 'commandes'])
            ->orderBy('numero')
            ->get();

        // Stock restant par semi et par type (la commande modifiée n'est pas comptée).
        $stocks = $semis->mapWithKeys(fn (Semi $semi) => [$semi->id => [
            'renseigne' => $semi->chargementRenseigne(),
            'transporte32' => $semi->ciment32,
            'transporte42' => $semi->ciment42,
            'restant32' => $semi->quantiteRestante('32', $commande->id),
            'restant42' => $semi->quantiteRestante('42', $commande->id),
            // Prix cimenterie à la date du bordereau : base de la commission affichée en direct.
            'tarif32' => $semi->tarif('32'),
            'tarif42' => $semi->tarif('42'),
        ]]);

        return [
            'commande' => $commande,
            'clients' => Client::orderBy('nom')->with('avances.paiements')->get(),
            'semis' => $semis,
            'stocks' => $stocks,
        ];
    }
}
