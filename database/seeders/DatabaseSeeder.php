<?php

namespace Database\Seeders;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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

        // Un étudiant sans stage, pour essayer l'écran « Nouveau stage ».
        User::factory()->intern()->create([
            'name' => 'Étudiant Sans Stage',
            'email' => 'sans-stage@example.com',
        ]);
        // Les stagiaires du tableur du client (2026-2027).
        $stages = [
            ['Camille Rasquin', 'Pixelune SRL', '0749.467.786', 'Grégory Vanderlinden', '2027-03-01', '2027-04-08', 'oui'],
            ['Thomas Delhaye', 'Codeloft SRL', '0573.856.391', 'Sarah Vandamme', '2027-02-15', '2027-04-23', 'oui'],
            ['Julie Gérard', 'Agence Ondine', '0480.986.534', 'Pierre-Yves Collard', '2027-03-01', '2027-04-08', 'oui'],
            ['Maxime Dumont', 'Mosaïk Digital', '0611.969.249', 'Hélène Masson', '2027-01-11', '2027-02-12', 'oui'],
            ['Aïcha Diop', 'Webatelier Jodoigne', '0425.923.578', 'Marc Delvaux', '2027-03-08', '2027-04-09', 'oui'],
            ['Nicolas Henrard', 'Datavague SA', '0438.888.934', 'Isabelle Goffin', '2027-03-01', '2027-04-06', 'oui'],
            ['Laura Wilmotte', 'Pixelune SRL', '0749.467.786', 'Grégory Vanderlinden', '2027-03-15', '2027-04-23', 'oui'],
            ['Mateusz Kowalski', 'Studio Brabant Web', '0840.918.276', 'Caroline Thiry', '2027-03-01', '2027-04-08', 'oui'],
            ['Sophie Lecomte', 'ASBL Les Ateliers du Lac', null, 'Bernard Lemaire', '2027-02-08', '2027-03-19', 'oui'],
            ['Olivier Claes', 'Codeloft SRL', '0573.856.391', 'Sarah Vandamme', '2027-03-01', '2027-04-08', 'oui'],
            ['Chloé Dethier', 'Agence Ondine', '0480.986.534', 'Pierre-Yves Collard', '2027-03-22', '2027-04-30', 'non'],
            ['Samuel Mukendi', 'Mosaïk Digital', '0611.969.249', 'Hélène Masson', '2027-03-01', '2027-04-08', 'oui'],
            ['Antoine Piron', 'Datavague SA', '0438.888.934', 'Isabelle Goffin', '2027-01-18', '2027-02-19', 'oui'],
            ['Bastien Wauters', 'Imprimerie Hanssens', '0687.699.461', 'Didier Hanssens', '2027-03-01', '2027-04-15', 'oui'],
            ['Khadija Amrani', 'Studio Brabant Web', '0840.918.276', 'Caroline Thiry', '2027-03-08', '2027-04-16', 'oui'],
            ['Marie Collignon', 'Webatelier Jodoigne', '0425.923.578', 'Marc Delvaux', '2027-03-01', '2027-04-08', 'oui'],
            ['Quentin Fontaine', 'Garage Dewulf & Fils', '0450.535.682', 'Luc Dewulf', '2027-03-01', '2027-04-08', 'employé'],
            ['Emre Yilmaz', 'Codeloft SRL', '0573.856.391', 'Sarah Vandamme', '2027-03-15', '2027-04-23', 'oui'],
            ['Élodie Jacquet', 'Agence Ondine', '0480.986.534', 'Pierre-Yves Collard', '2027-03-01', '2027-04-08', 'oui'],
            ['Romain Dubois', 'Datavague SA', '0438.888.934', 'Isabelle Goffin', '2027-03-08', '2027-04-16', 'oui'],
            ['Ana Ferreira', 'Mosaïk Digital', '0611.969.249', 'Hélène Masson', '2027-02-08', '2027-03-12', 'oui'],
            ['Pauline Leclercq', 'Studio Brabant Web', '0840.918.276', 'Caroline Thiry', '2027-04-12', '2027-04-30', 'non'],
            ['Jérôme Bodart', 'ASBL Les Ateliers du Lac', null, 'Bernard Lemaire', '2027-03-01', '2027-04-08', 'oui'],
            ['Mélanie Gilson', 'Imprimerie Hanssens', '0687.699.461', 'Didier Hanssens', '2027-03-15', '2027-04-23', 'oui'],
        ];

        foreach ($stages as [$nom, $entreprise, $bce, $maitre, $debut, $fin, $convention]) {
            $stagiaire = User::factory()->intern()->create([
                'name' => $nom,
                'email' => Str::slug($nom, '.').'@etu.example',
            ]);
            $stage = Internship::factory()->for($stagiaire, 'intern');
            if ($convention === 'oui') {
                $stage = $stage->signed();
            }

            $stage->create([
                'company_name' => $entreprise,
                'company_number' => $bce,
                'mentor_name' => $maitre,
                'starts_on' => $debut,
                'ends_on' => $fin,
                'already_employed' => $convention === 'employé',
            ]);
        }
    }
}
