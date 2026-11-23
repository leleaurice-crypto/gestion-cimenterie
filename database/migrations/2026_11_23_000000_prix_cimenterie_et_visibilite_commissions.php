<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Chaque compte voit ou non les commissions (case cochée à la création du compte).
 * - Prix cimenterie par type de ciment, avec une date d'application.
 * - Prix cimenterie retenu sur chaque commande : commission = prix de vente − prix cimenterie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('voit_commissions')->default(false)->after('is_admin');
        });

        // Les administrateurs existants (le propriétaire de l'application) voient les commissions.
        DB::table('users')->where('is_admin', true)->update(['voit_commissions' => true]);

        Schema::create('prix_cimenterie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 2); // '32' ou '42'
            $table->decimal('prix', 12, 2);
            $table->date('date_application');
            $table->timestamps();

            $table->unique(['user_id', 'type', 'date_application']);
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->decimal('prix_cimenterie32', 12, 2)->nullable()->after('prix32');
            $table->decimal('prix_cimenterie42', 12, 2)->nullable()->after('prix42');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropColumn(['prix_cimenterie32', 'prix_cimenterie42']);
        });

        Schema::dropIfExists('prix_cimenterie');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('voit_commissions');
        });
    }
};
