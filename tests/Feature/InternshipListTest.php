<?php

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
