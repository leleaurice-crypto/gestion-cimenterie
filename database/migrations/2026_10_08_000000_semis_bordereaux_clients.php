<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Un semi est un bordereau de livraison de la cimenterie : il est établi au nom d'un client
 * (le titulaire), avec le prix cimenterie de chaque type de ciment et une destination.
 *
 * Le nom libre du semi est remplacé par le client titulaire, retrouvé d'après ce nom
 * (ou, à défaut, d'après le client de la première commande du semi).
 */
return new class extends Migration
{
    private const MOTS_IGNORES = ['ETS', 'ETABLISSEMENTS', 'QUINCAILLERIE', 'QUINCALLERIE', 'MR', 'M', 'SARL', 'SA', 'CONSTRUCTION', 'CONST', 'DE', 'DU', 'LA', 'LE', 'CL'];

    public function up(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('periode_id')->constrained('clients')->restrictOnDelete();
            $table->decimal('prix32', 10, 2)->nullable()->after('quantite32');
            $table->decimal('prix42', 10, 2)->nullable()->after('quantite42');
            $table->string('destination')->nullable()->after('date_livraison');
        });

        $clients = DB::table('clients')->get(['id', 'user_id', 'nom']);

        foreach (DB::table('semis')->get() as $semi) {
            $commandes = DB::table('commandes')->where('semi_id', $semi->id)->orderBy('id')->get();

            DB::table('semis')->where('id', $semi->id)->update([
                'client_id' => $this->titulaire($semi, $clients->where('user_id', $semi->user_id), $commandes),
                'prix32' => $this->prixCimenterie('32', $semi, $commandes),
                'prix42' => $this->prixCimenterie('42', $semi, $commandes),
                'destination' => config('cimenterie.destination'),
            ]);
        }

        Schema::table('semis', function (Blueprint $table) {
            $table->dropColumn('nom');
        });
    }

    public function down(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->string('nom')->nullable()->after('numero');
        });

        foreach (DB::table('semis')->whereNotNull('client_id')->get(['id', 'client_id']) as $semi) {
            DB::table('semis')->where('id', $semi->id)->update([
                'nom' => DB::table('clients')->where('id', $semi->client_id)->value('nom'),
            ]);
        }

        Schema::table('semis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn(['prix32', 'prix42', 'destination']);
        });
    }

    /**
     * Client dont le nom correspond à celui du semi (« ETS ZEBAZE » ↔ « ZEBAZE »),
     * sinon le client de la première commande du semi.
     */
    private function titulaire($semi, $clients, $commandes): ?int
    {
        $nom = $this->normaliser($semi->nom ?? '');

        if ($nom !== '') {
            $exacts = $clients->filter(fn ($c) => $this->normaliser($c->nom) === $nom);

            if ($exacts->count() === 1) {
                return $exacts->first()->id;
            }

            $proches = $clients->filter(function ($c) use ($nom) {
                $client = $this->normaliser($c->nom);

                return $client !== '' && (str_contains(" $client ", " $nom ") || str_contains(" $nom ", " $client "));
            });

            if ($proches->count() === 1) {
                return $proches->first()->id;
            }
        }

        return $commandes->first()?->client_id;
    }

    private function normaliser(string $nom): string
    {
        $mots = preg_split('/[^A-Z0-9]+/', Str::upper(Str::ascii($nom)), -1, PREG_SPLIT_NO_EMPTY);

        return implode(' ', array_diff($mots, self::MOTS_IGNORES));
    }

    /**
     * Prix cimenterie d'un sac : prix de vente moins la commission par sac d'une commande
     * de ce type sur le semi, sinon le prix par défaut si le semi transporte ce type.
     */
    private function prixCimenterie(string $type, $semi, $commandes): ?float
    {
        $commande = $commandes->first(fn ($c) => $c->{'ciment'.$type} && $c->{'prix'.$type} !== null);

        if ($commande) {
            return (float) $commande->{'prix'.$type} - (float) $commande->prix_commission;
        }

        return $semi->{'ciment'.$type} ? (float) config('cimenterie.prix.'.$type) : null;
    }
};
