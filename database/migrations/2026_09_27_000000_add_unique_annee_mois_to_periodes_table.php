<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Empêche de créer deux fois la même période (même année, même mois).
     */
    public function up(): void
    {
        Schema::table('periodes', function (Blueprint $table) {
            $table->unique(['annee', 'mois']);
        });
    }

    public function down(): void
    {
        Schema::table('periodes', function (Blueprint $table) {
            $table->dropUnique(['annee', 'mois']);
        });
    }
};
