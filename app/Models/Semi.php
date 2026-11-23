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
     * Date qui fixe le prix cimenterie du bordereau : sa date de livraison, sinon aujourd'hui.
     */
    public function dateTarif(): string
    {
        return ($this->date_livraison ?? today())->toDateString();
    }

    /** @var array<string, ?float> */
    private array $tarifs = [];

    /**
     * Prix en vigueur dans « Prix cimenterie » à la date du bordereau ; null s'il n'est pas saisi.
     */
    public function tarif(string $type): ?float
    {
        $cle = $type.'|'.$this->dateTarif();

        if (! array_key_exists($cle, $this->tarifs)) {
            $this->tarifs[$cle] = PrixCimenterie::applicable($type, $this->dateTarif());
        }

        return $this->tarifs[$cle];
    }

    /**
     * Prix cimenterie d'un sac : le prix saisi dans « Prix cimenterie » à la date du bordereau.
     * À défaut (anciens bordereaux), il est déduit des commandes : prix de vente − commission par sac.
     * Null si rien ne permet de le connaître.
     */
    public function prixCimenterie(string $type): ?float
    {
        if (($tarif = $this->tarif($type)) !== null) {
            return $tarif;
        }

        $commande = $this->commandes->first(fn ($c) => $c->{'ciment'.$type} && $c->{'prix'.$type} !== null);

        if (! $commande) {
            return null;
        }

        return $commande->{'prix_cimenterie'.$type} !== null
            ? (float) $commande->{'prix_cimenterie'.$type}
            : (float) $commande->{'prix'.$type} - (float) $commande->prix_commission;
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
