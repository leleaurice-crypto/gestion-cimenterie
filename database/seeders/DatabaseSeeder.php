<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Les comptes utilisateurs se créent avec : php artisan utilisateur:creer <email>
     */
    public function run(): void
    {
        $this->call(PeriodeSeeder::class);
    }
}
