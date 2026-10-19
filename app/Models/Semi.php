<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Semi extends Model
{
    use AppartientAuCommercial, HasFactory;

    public const LIVRAISON_LIVREE = 'livree';
    public const LIVRAISON_A_VENIR = 'a_venir';
    public const LIVRAISON_SANS_DATE = 'sans_date';

    protected $fillable = [
        'numero',
        'client_id',
        'periode_id',
        'date_livraison',
        'ciment32',
        'quantite32',
        'ciment42',
        'quantite42',
    ];

    protected function casts(): array
    {
        return [
            'date_livraison' => 'date',
            'ciment32' => 'boolean',
            'ciment42' => 'boolean',
            'quantite32' => 'integer',
            'quantite42' => 'integer',
        ];
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    /**
     * Client titulaire du bordereau : celui que la cimenterie connaît, même si le ciment
     * est distribué à d'autres clients.
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }

    public function getStatutLivraisonAttribute(): string
    {
        if (! $this->date_livraison) {
            return self::LIVRAISON_SANS_DATE;
        }

        return $this->date_livraison->isAfter(today()) ? self::LIVRAISON_A_VENIR : self::LIVRAISON_LIVREE;
    }

    /**
     * Le chargement (types et quantités) a-t-il été renseigné ?
     * Les semis créés avant cette fonctionnalité ne le sont pas : aucune limite ne s'applique.
     */
    public function chargementRenseigne(): bool
    {
        return $this->ciment32 || $this->ciment42;
    }

    /**
     * Sacs chargés pour un type ('32' ou '42') ; 0 si le semi ne transporte pas ce type.
     */
    public function quantiteChargee(string $type): int
    {
        return $this->{'ciment'.$type} ? (int) $this->{'quantite'.$type} : 0;
    }

    /**
     * Sacs déjà commandés pour un type, en ignorant éventuellement une commande (cas de la modification).
     */
    public function quantiteCommandee(string $type, ?int $saufCommandeId = null): int
    {
        return (int) $this->commandes
            ->when($saufCommandeId, fn ($liste) => $liste->where('id', '!=', $saufCommandeId))
            ->sum(fn ($commande) => $commande->{'ciment'.$type} ? (int) $commande->{'quantite'.$type} : 0);
    }

    /**
     * Sacs encore disponibles pour un type ; null si le chargement n'est pas renseigné (pas de limite).
     */
    public function quantiteRestante(string $type, ?int $saufCommandeId = null): ?int
    {
        if (! $this->chargementRenseigne()) {
            return null;
        }

        return $this->quantiteChargee($type) - $this->quantiteCommandee($type, $saufCommandeId);
    }

    /**
     * Types de ciment du bordereau ('32', '42').
     *
     * @return list<string>
     */
    public function types(): array
    {
        return array_values(array_filter(['32', '42'], fn ($type) => $this->{'ciment'.$type}));
    }

    public function getSacsChargesAttribute(): int
    {
        return $this->quantiteChargee('32') + $this->quantiteChargee('42');
    }

    public function getTonnesAttribute(): float
    {
        return $this->sacs_charges / config('cimenterie.sacs_par_tonne');
    }

    /**
     * Prix cimenterie d'un sac, déduit des commandes du bordereau : prix de vente − commission par sac.
     * Null si aucune commande de ce type n'est encore passée sur le bordereau.
     */
    public function prixCimenterie(string $type): ?float
    {
        $commande = $this->commandes->first(fn ($c) => $c->{'ciment'.$type} && $c->{'prix'.$type} !== null);

        return $commande ? (float) $commande->{'prix'.$type} - (float) $commande->prix_commission : null;
    }

    /**
     * Montant dû à la cimenterie : sacs chargés × prix cimenterie, par type.
     */
    public function getMontantCimenterieAttribute(): float
    {
        return array_sum(array_map(
            fn ($type) => $this->quantiteChargee($type) * (float) $this->prixCimenterie($type),
            $this->types()
        ));
    }
}
