<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('semis', function (Blueprint $table) {

        $table->date('date_livraison')
            ->nullable()
            ->after('periode_id');

    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('semis', function (Blueprint $table) {
            $table->dropColumn('date_livraison');
        });
    }
};
