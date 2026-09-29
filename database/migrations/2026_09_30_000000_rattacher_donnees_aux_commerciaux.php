<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plusieurs commerciaux : chaque client, semi, commande, paiement et avance appartient
 * à un utilisateur. Les données existantes sont rattachées au premier compte, qui devient
 * administrateur (il crée les comptes des autres commerciaux).
 */
return new class extends Migration
{
    private const TABLES = ['clients', 'semis', 'commandes', 'paiements', 'avances'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->boolean('actif')->default(true)->after('is_admin');
        });

        foreach (self::TABLES as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users');
            });
        }

        $premier = DB::table('users')->min('id');

        if ($premier) {
            DB::table('users')->update(['is_admin' => true]);

            foreach (self::TABLES as $nom) {
                DB::table($nom)->whereNull('user_id')->update(['user_id' => $premier]);
            }
        }

        // Un numéro de semi n'est plus unique que pour un même commercial.
        Schema::table('semis', function (Blueprint $table) {
            $table->dropUnique(['numero']);
            $table->unique(['user_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'numero']);
            $table->unique('numero');
        });

        foreach (self::TABLES as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'actif']);
        });
    }
};
