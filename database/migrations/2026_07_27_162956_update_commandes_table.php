<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {

            // Type CPJ 32.5
            $table->boolean('ciment32')->default(false);

            $table->integer('quantite32')->nullable();

            $table->decimal('prix32',10,2)->nullable();

            // Type CPJ 42.5
            $table->boolean('ciment42')->default(false);

            $table->integer('quantite42')->nullable();

            $table->decimal('prix42',10,2)->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {

            $table->dropColumn([
                'ciment32',
                'quantite32',
                'prix32',
                'ciment42',
                'quantite42',
                'prix42'
            ]);

        });
    }
};