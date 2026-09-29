<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Avances de paiement : sommes versées par un client avant d'être affectées à une commande.
     */
    public function up(): void
    {
        Schema::create('avances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('client_id')
                ->constrained()
                ->restrictOnDelete();

            $table->decimal('montant', 15, 2);

            $table->date('date_avance');

            $table->text('observation')->nullable();

            $table->timestamps();
        });

        // Un paiement prélevé sur une avance garde le lien vers celle-ci.
        Schema::table('paiements', function (Blueprint $table) {
            $table->foreignId('avance_id')
                ->nullable()
                ->after('commande_id')
                ->constrained('avances')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropForeign(['avance_id']);
            $table->dropColumn('avance_id');
        });

        Schema::dropIfExists('avances');
    }
};
