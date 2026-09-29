<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Données propres à chaque commercial : un utilisateur connecté ne voit et ne modifie
 * que ses propres enregistrements, et tout nouvel enregistrement lui est rattaché.
 *
 * Le filtre s'applique à toutes les requêtes Eloquent, y compris la résolution des
 * routes : l'identifiant d'une commande d'un autre commercial donne une page 404.
 */
trait AppartientAuCommercial
{
    protected static function bootAppartientAuCommercial(): void
    {
        static::addGlobalScope('commercial', function (Builder $query) {
            if ($id = auth()->id()) {
                $query->where($query->qualifyColumn('user_id'), $id);
            }
        });

        static::creating(function ($modele) {
            $modele->user_id ??= auth()->id();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
