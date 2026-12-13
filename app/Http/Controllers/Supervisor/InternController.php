<?php

namespace App\Http\Controllers\Supervisor;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Création des comptes étudiants par les superviseurs (route protégée par role:supervisor). */
class InternController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;
        /** Formulaire « Nouveau stagiaire ». */
    public function create(): Response
    {
        return Inertia::render('supervisor/InternCreate');
    }
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        $intern = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => Role::Intern,
        ]);
        // Le compte est créé par un superviseur : l'adresse est considérée comme vérifiée.
        $intern->email_verified_at = now();
        $intern->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Compte étudiant créé.']);

        // Étape suivante du scénario 1 : créer le stage de ce stagiaire.
        return to_route('supervisor.internships.create');
    }
}
