<?php

use App\Enums\AgreementStatus;
use App\Models\Internship;
use App\Models\User;

test('un superviseur voit la liste des stages', function () {
    $superviseur = User::factory()->supervisor()->create();
    Internship::factory()->count(3)->create();

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index'))
        ->assertOk();
});

test('un étudiant ne peut pas voir la liste des stages', function () {
    $etudiant = User::factory()->intern()->create();

    $this->actingAs($etudiant)
        ->get(route('supervisor.internships.index'))
        ->assertForbidden();
});
test('la recherche filtre par entreprise ou par nom d\'étudiant', function () {
    $superviseur = User::factory()->supervisor()->create();
    $camille = User::factory()->intern()->create(['name' => 'Camille Rasquin']);
    Internship::factory()->for($camille, 'intern')->create(['company_name' => 'Pixelune SRL']);
    Internship::factory()->create(['company_name' => 'Datavague SA']);

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index', ['search' => 'pixel']))
        ->assertInertia(fn ($page) => $page->has('internships.data', 1));

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index', ['search' => 'rasquin']))
        ->assertInertia(fn ($page) => $page->has('internships.data', 1));
});
test('le filtre convention ne montre que les stages en attente', function () {
    $superviseur = User::factory()->supervisor()->create();
    Internship::factory()->signed()->count(2)->create();
    Internship::factory()->create(); // en attente

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index', ['status' => AgreementStatus::Pending->value]))
        ->assertInertia(fn ($page) => $page->has('internships.data', 1));
});
test('le tri par entreprise décroissant met Zeta en premier', function () {
    $superviseur = User::factory()->supervisor()->create();
    Internship::factory()->create(['company_name' => 'Alpha SRL']);
    Internship::factory()->create(['company_name' => 'Zeta SA']);

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index', ['sort' => 'company_name', 'direction' => 'desc']))
        ->assertInertia(fn ($page) => $page->where('internships.data.0.company_name', 'Zeta SA'));
});

test('la liste est paginée par 10', function () {
    $superviseur = User::factory()->supervisor()->create();
    Internship::factory()->count(15)->create();

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index'))
        ->assertInertia(fn ($page) => $page->has('internships.data', 10)->where('internships.last_page', 2));

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index', ['page' => 2]))
        ->assertInertia(fn ($page) => $page->has('internships.data', 5));
});

test('la page Nouveau stage ne propose que les étudiants sans stage', function () {
    $superviseur = User::factory()->supervisor()->create();
    $libre = User::factory()->intern()->create(['name' => 'Libre']);
    Internship::factory()->create(); // un étudiant qui a déjà un stage

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('supervisor/InternshipCreate')
            ->has('interns', 1)
            ->where('interns.0.name', 'Libre'));
});

test('la page Nouveau stagiaire s\'affiche pour un superviseur', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('supervisor.interns.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('supervisor/InternCreate'));
});

test('un étudiant ne peut pas ouvrir la page Nouveau stagiaire', function () {
    $this->actingAs(User::factory()->intern()->create())
        ->get(route('supervisor.interns.create'))
        ->assertForbidden();
});
