<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versements à la cimenterie : un bordereau de versement bancaire (BV) est déposé pour un
 * bordereau de livraison (semi). L'excédent éventuel paie les livraisons suivantes.
 *
 * La commission n'est plus saisie à la main sur les paiements : elle se déduit des montants
 * (le paiement d'un client couvre d'abord la part cimenterie de sa commande).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('semi_id')->constrained('semis')->restrictOnDelete();
            // Paiement client à l'origine du dépôt, s'il a été saisi avec ce paiement.
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->string('numero_bv');
            $table->date('date_versement');
            $table->decimal('montant', 15, 2);
            $table->text('observation')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'numero_bv']);
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn('commission_prelevee');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->decimal('commission_prelevee', 15, 2)->default(0)->after('montant_paye');
        });

        Schema::dropIfExists('versements');
    }
};
