<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prix de vente attribué à chaque client (32.5 et 42.5), repris automatiquement sur ses commandes.
 * Les clients existants reçoivent le prix de leur dernière commande.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->decimal('prix32', 12, 2)->nullable()->after('quartier');
            $table->decimal('prix42', 12, 2)->nullable()->after('prix32');
        });

        foreach (['32', '42'] as $type) {
            $derniers = DB::table('commandes')
                ->whereNotNull('prix'.$type)
                ->where('prix'.$type, '>', 0)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['client_id', 'prix'.$type])
                ->keyBy('client_id'); // la dernière commande de chaque client l'emporte

            foreach ($derniers as $clientId => $commande) {
                DB::table('clients')->where('id', $clientId)->update(['prix'.$type => $commande->{'prix'.$type}]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['prix32', 'prix42']);
        });
    }
};
