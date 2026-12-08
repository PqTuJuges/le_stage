<?php

use App\Enums\AgreementStatus;
use App\Models\Internship;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

test('le seeder crée le superviseur et les 25 stagiaires', function () {
    expect(User::where('role', 'supervisor')->count())->toBe(1);
    expect(User::where('role', 'intern')->count())->toBe(25);
    expect(Internship::count())->toBe(25);
});

test('les stagiaires du tableur ont un e-mail prévisible', function () {
    expect(User::where('email', 'camille.rasquin@etu.example')->exists())->toBeTrue();
    expect(User::where('email', 'chloe.dethier@etu.example')->exists())->toBeTrue();
});

test('Chloé attend sa convention et Quentin travaille déjà au garage', function () {
    $chloe = User::where('email', 'chloe.dethier@etu.example')->first()->internship;
    expect($chloe->agreement_status)->toBe(AgreementStatus::Pending);

    $quentin = User::where('email', 'quentin.fontaine@etu.example')->first()->internship;
    expect($quentin->already_employed)->toBeTrue();
});

test('aucun stage du seeder ne finit après le 30 avril (R4)', function () {
    expect(Internship::where('ends_on', '>', '2027-04-30')->count())->toBe(0);
});

test('avec les données du seeder, la liste des stages fait 3 pages', function () {
    $superviseur = User::where('email', 'superviseur@example.com')->first();

    $this->actingAs($superviseur)
        ->get(route('supervisor.internships.index'))
        ->assertInertia(fn ($page) => $page->has('internships.data', 10)->where('internships.last_page', 3));
});
