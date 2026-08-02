<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::table('semis', function (Blueprint $table) {

            $table->foreignId('periode_id')
                ->after('id')
                ->constrained('periodes')
                ->cascadeOnDelete();

        });
    }


    public function down(): void
    {
        Schema::table('semis', function (Blueprint $table) {

            $table->dropForeign(['periode_id']);

            $table->dropColumn('periode_id');

        });
    }

};