<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chargement du semi : types de ciment transportés et nombre de sacs par type.
     *
     * Les semis existants restent « non renseignés » (aucun type coché) :
     * aucune limite n'est appliquée à leurs commandes tant qu'ils ne sont pas complétés.
     */
    public function up(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->boolean('ciment32')->default(false)->after('date_livraison');
            $table->integer('quantite32')->nullable()->after('ciment32');
            $table->boolean('ciment42')->default(false)->after('quantite32');
            $table->integer('quantite42')->nullable()->after('ciment42');
        });
    }

    public function down(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->dropColumn(['ciment32', 'quantite32', 'ciment42', 'quantite42']);
        });
    }
};
