<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clôture d'un mois pour un commercial : automatique quand le mois est terminé, tout encaissé
 * et toutes les commissions prélevées ; l'administrateur peut le rouvrir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clotures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained()->cascadeOnDelete();
            $table->string('statut', 10); // 'cloturee' ou 'rouverte'
            $table->timestamp('cloturee_le')->nullable();
            $table->timestamp('rouverte_le')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'periode_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clotures');
    }
};
