<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Peuple la table users avec un compte administrateur fixe + 9 utilisateurs aleatoires.
     *
     * Connexion de test :
     *   email    : admin@example.com
     *   password : password
     */
    public function run(): void
    {
        // Compte admin connu (utile pour se connecter rapidement)
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Administrateur',
                'password' => Hash::make('password'),
            ],
        );

        // Quelques utilisateurs nommes
        $users = [
            ['name' => 'Alice Martin',  'email' => 'alice@example.com'],
            ['name' => 'Bob Dupont',    'email' => 'bob@example.com'],
            ['name' => 'Chloe Bernard', 'email' => 'chloe@example.com'],
            ['name' => 'David Leroy',   'email' => 'david@example.com'],
            ['name' => 'Emma Petit',    'email' => 'emma@example.com'],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'     => $u['name'],
                    'password' => Hash::make('password'),
                ],
            );
        }

        // 5 utilisateurs aleatoires supplementaires via la factory
        User::factory()->count(5)->create();
    }
}
