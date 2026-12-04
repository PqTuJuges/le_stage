<?php

namespace Database\Seeders;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Comptes de démonstration (mot de passe : « password »). */
    public function run(): void
    {
        User::factory()->supervisor()->create([
            'name' => 'Superviseur',
            'email' => 'superviseur@example.com',
        ]);

        $etudiant = User::factory()->intern()->create([
            'name' => 'Camille Étudiant',
            'email' => 'etudiant@example.com',
        ]);

        Internship::factory()->for($etudiant, 'intern')->create([
            'company_name' => 'Entreprise Exemple SRL',
        ]);
    }
}
