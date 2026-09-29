<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreerUtilisateur extends Command
{
    protected $signature = 'utilisateur:creer
                            {email : Adresse e-mail de connexion}
                            {--nom= : Nom affiché}
                            {--password= : Mot de passe (demandé si absent)}
                            {--admin : Administrateur (gère les comptes des commerciaux)}';

    protected $description = 'Crée un compte utilisateur pour accéder à l\'application';

    public function handle(): int
    {
        $email = $this->argument('email');
        $nom = $this->option('nom') ?: $this->ask('Nom affiché', 'Administrateur');
        $password = $this->option('password') ?: $this->secret('Mot de passe (8 caractères minimum)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $nom, 'password' => $password],
            [
                'email' => ['required', 'email', 'unique:users,email'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        User::create(['name' => $nom, 'email' => $email, 'password' => $password, 'is_admin' => (bool) $this->option('admin')]);

        $this->info("Utilisateur {$email} créé.");

        return self::SUCCESS;
    }
}
