<?php

namespace App\Http\Requests;

use App\Models\Commande;
use App\Models\Semi;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommandeRequest extends FormulaireRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ciment32' => $this->boolean('ciment32'),
            'ciment42' => $this->boolean('ciment42'),
        ]);
    }

    /**
     * Prix cimenterie retenus pour la commande, par type coché (renseigné par verifierPrixCimenterie).
     *
     * @var array<string, float>
     */
    private array $prixCimenterie = [];

    private ?Semi $semiChoisi = null;

    private function semi(): ?Semi
    {
        return $this->semiChoisi ??= Semi::with('commandes')->find($this->input('semi_id'));
    }

    public function rules(): array
    {
        $periode = $this->attributes->get('periodeCourante');

        return [
            // Seuls les clients et semis du commercial connecté sont acceptés.
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'semi_id' => [
                'required', 'integer',
                Rule::exists('semis', 'id')->where('periode_id', $periode?->id)->where('user_id', $this->user()->id),
            ],
            'ciment32' => ['boolean'],
            'quantite32' => ['nullable', 'required_if:ciment32,true', 'integer', 'min:1'],
            'prix32' => ['nullable', 'required_if:ciment32,true', 'numeric', 'min:0'],
            'ciment42' => ['boolean'],
            'quantite42' => ['nullable', 'required_if:ciment42,true', 'integer', 'min:1'],
            'prix42' => ['nullable', 'required_if:ciment42,true', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('ciment32') && ! $this->boolean('ciment42')) {
                    $validator->errors()->add('ciment32', 'Sélectionnez au moins un type de ciment (CPJ 32.5 ou CPJ 42.5).');
                }

                $this->verifierChargementDuSemi($validator);
                $this->verifierPrixCimenterie($validator);
                $this->verifierDejaPaye($validator);
            },
        ];
    }

    /**
     * Chaque type coché doit avoir un prix cimenterie en vigueur à la date du bordereau,
     * et le prix de vente ne peut pas être inférieur à ce prix (commission négative).
     */
    private function verifierPrixCimenterie(Validator $validator): void
    {
        if ($validator->errors()->has('semi_id') || ! $semi = $this->semi()) {
            return;
        }

        foreach (['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle) {
            if (! $this->boolean('ciment'.$type)) {
                continue;
            }

            $tarif = $semi->tarif($type);

            if ($tarif === null) {
                $validator->errors()->add(
                    'prix'.$type,
                    "Aucun prix cimenterie du {$libelle} n'est enregistré pour le ".\Illuminate\Support\Carbon::parse($semi->dateTarif())->format('d/m/Y')
                    .' (date du bordereau). Ajoutez-le dans le menu « Prix cimenterie ».'
                );

                continue;
            }

            $this->prixCimenterie[$type] = $tarif;

            if (! $validator->errors()->has('prix'.$type) && (float) $this->input('prix'.$type) < $tarif) {
                $validator->errors()->add(
                    'prix'.$type,
                    "Le prix de vente du {$libelle} ne peut pas être inférieur au prix cimenterie (".format_fcfa($tarif).').'
                );
            }
        }
    }

    /**
     * En modification : le nouveau montant ne peut pas être inférieur à ce que le client a déjà payé,
     * ni la nouvelle commission à la commission déjà prélevée.
     */
    private function verifierDejaPaye(Validator $validator): void
    {
        $commande = $this->route('commande');

        if (! $commande instanceof Commande || $validator->errors()->isNotEmpty()) {
            return;
        }

        $nouveau = Commande::calculerMontants($this->preparer($this->only([
            'ciment32', 'quantite32', 'prix32', 'ciment42', 'quantite42', 'prix42',
        ])));
        $dejaPaye = round((float) $commande->paiements()->sum('montant_paye'), 2);
        $dejaPrelevee = round((float) $commande->paiements()->sum('commission_prelevee'), 2);

        if (round($nouveau['montant_total'], 2) < $dejaPaye) {
            $validator->errors()->add(
                'montant_total',
                'Le nouveau montant ('.format_fcfa($nouveau['montant_total']).') est inférieur à ce que le client a déjà payé ('
                .format_fcfa($dejaPaye).'). Modifiez ou supprimez d\'abord ses paiements.'
            );
        }

        if (round($nouveau['commission_totale'], 2) < $dejaPrelevee) {
            $validator->errors()->add(
                'commission_totale',
                'La nouvelle commission ('.format_fcfa($nouveau['commission_totale']).') est inférieure à la commission déjà prélevée ('
                .format_fcfa($dejaPrelevee).'). Corrigez d\'abord les commissions prélevées sur ses paiements.'
            );
        }
    }

    /**
     * La quantité commandée par type ne doit pas dépasser ce qui reste sur le semi.
     */
    private function verifierChargementDuSemi(Validator $validator): void
    {
        if ($validator->errors()->has('semi_id')) {
            return;
        }

        $semi = $this->semi();

        if (! $semi || ! $semi->chargementRenseigne()) {
            return;
        }

        $commande = $this->route('commande');
        $saufId = $commande instanceof Commande ? $commande->id : null;

        foreach (['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle) {
            if (! $this->boolean('ciment'.$type) || $validator->errors()->has('quantite'.$type)) {
                continue;
            }

            if (! $semi->{'ciment'.$type}) {
                $validator->errors()->add('quantite'.$type, "Le semi {$semi->numero} ne transporte pas de {$libelle}.");

                continue;
            }

            $restant = $semi->quantiteRestante($type, $saufId);

            if ((int) $this->input('quantite'.$type) > $restant) {
                $validator->errors()->add(
                    'quantite'.$type,
                    "Quantité trop élevée : il ne reste que {$restant} sac(s) de {$libelle} sur le semi {$semi->numero}."
                );
            }
        }
    }

    public function messages(): array
    {
        return parent::messages() + [
            'semi_id.exists' => 'Le semi choisi n\'appartient pas à la période active.',
            'quantite32.min' => 'La quantité doit être d\'au moins 1 sac.',
            'quantite42.min' => 'La quantité doit être d\'au moins 1 sac.',
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'client',
            'semi_id' => 'semi',
            'quantite32' => 'quantité CPJ 32.5',
            'prix32' => 'prix CPJ 32.5',
            'quantite42' => 'quantité CPJ 42.5',
            'prix42' => 'prix CPJ 42.5',
        ];
    }

    /**
     * Données prêtes à enregistrer : les champs d'un type non coché sont vidés, et le prix
     * cimenterie en vigueur est retenu pour chaque type (commission = prix de vente − prix cimenterie).
     */
    public function donneesCommande(): array
    {
        return $this->preparer($this->safe()->only([
            'client_id', 'semi_id',
            'ciment32', 'quantite32', 'prix32',
            'ciment42', 'quantite42', 'prix42',
        ]));
    }

    private function preparer(array $donnees): array
    {
        foreach (['32', '42'] as $type) {
            $coche = ! empty($donnees['ciment'.$type]);

            if (! $coche) {
                $donnees['quantite'.$type] = null;
                $donnees['prix'.$type] = null;
            }

            $donnees['prix_cimenterie'.$type] = $coche ? ($this->prixCimenterie[$type] ?? null) : null;
        }

        // Ancienne commission unique par sac : remplacée par le calcul par type.
        $donnees['prix_commission'] = 0;

        return $donnees;
    }
}
