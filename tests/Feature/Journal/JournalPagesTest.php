<?php

use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->etudiant = User::factory()->intern()->create();
    $this->stage = Internship::factory()
        ->for($this->etudiant, 'intern')
        ->signed()
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);
});

/* ---------- Mon journal ---------- */

test('Mon journal liste les journées de l\'étudiant, la plus récente en premier', function () {
    JournalEntry::factory()->for($this->stage)->create(['worked_on' => '2026-03-03', 'hours' => 7.5]);
    JournalEntry::factory()->for($this->stage)->create(['worked_on' => '2026-03-05', 'hours' => 8]);
    JournalEntry::factory()->create(['worked_on' => '2026-03-04']); // autre étudiant

    $this->actingAs($this->etudiant)
        ->get(route('intern.journal.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('journal/Index')
            ->has('entries', 2)
            ->where('entries.0.workedOn', '2026-03-05')
            ->where('entries.1.workedOn', '2026-03-03')
            ->where('totalHours', 15.5)
        );
});

test('Mon journal s\'affiche sans stage', function () {
    $sansStage = User::factory()->intern()->create();

    $this->actingAs($sansStage)
        ->get(route('intern.journal.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('journal/Index')
            ->where('internship', null)
            ->has('entries', 0)
        );
});

/* ---------- Encoder une journée ---------- */

test('Encoder une journée affiche le formulaire du stage de l\'étudiant', function () {
    $this->actingAs($this->etudiant)
        ->get(route('intern.entries.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('journal/Create')
            ->where('internship.id', $this->stage->id)
            ->where('internship.agreementSigned', true)
            ->where('storeUrl', route('intern.entries.store', $this->stage, false))
        );
});

test('Encoder une journée signale une convention non signée', function () {
    $etudiant = User::factory()->intern()->create();
    Internship::factory()->for($etudiant, 'intern')->create();

    $this->actingAs($etudiant)
        ->get(route('intern.entries.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('internship.agreementSigned', false)
        );
});

test('Encoder une journée sans stage renvoie vers Mon journal', function () {
    $sansStage = User::factory()->intern()->create();

    $this->actingAs($sansStage)
        ->get(route('intern.entries.create'))
        ->assertRedirect(route('intern.journal.index'));
});

/* ---------- Actions interdites ---------- */

test('un superviseur ne peut pas ouvrir Mon journal', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('intern.journal.index'))
        ->assertForbidden();
});

test('un superviseur ne peut pas ouvrir Encoder une journée', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('intern.entries.create'))
        ->assertForbidden();
});

test('un visiteur non connecté est renvoyé vers la connexion', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['intern.journal.index', 'intern.entries.create']);
