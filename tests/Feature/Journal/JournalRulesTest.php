<?php

use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Règles métier de l'encodage d'une journée
|--------------------------------------------------------------------------
|
| R1 : la convention de stage doit être signée.
| R2 : la journée doit se situer dans la période du stage (bornes incluses).
| R3 : une seule entrée par jour et par stage.
|
| Ces tests ont été écrits avant l'implémentation des règles.
*/

beforeEach(function () {
    $this->etudiant = User::factory()->intern()->create();
    $this->stage = Internship::factory()
        ->for($this->etudiant, 'intern')
        ->signed()
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);
});

function journeeValide(array $surcharge = []): array
{
    return array_merge([
        'worked_on' => '2026-03-10',
        'hours' => 7.5,
        'location' => 'on_site',
        'tasks' => 'Développement de la fonctionnalité X',
    ], $surcharge);
}

/* ---------- R1 : convention signée ---------- */

test('R1 : on ne peut pas encoder une journée tant que la convention n\'est pas signée', function () {
    $etudiant = User::factory()->intern()->create();
    $stage = Internship::factory()
        ->for($etudiant, 'intern')
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);

    $this->actingAs($etudiant)
        ->post(route('intern.entries.store', $stage), journeeValide())
        ->assertSessionHasErrors('agreement');

    expect(JournalEntry::count())->toBe(0);
});

test('R1 : une fois la convention signée, la journée est encodée', function () {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('intern.journal.index'));

    expect($this->stage->entries()->count())->toBe(1);
});


test('R1 : un étudiant déjà employé encode sans convention signée (cas de Quentin)', function () {
    $quentin = User::factory()->intern()->create();
    $stage = Internship::factory()
        ->for($quentin, 'intern')
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27', 'already_employed' => true]);

    $this->actingAs($quentin)
        ->post(route('intern.entries.store', $stage), journeeValide())
        ->assertSessionHasNoErrors();

    expect($stage->entries()->count())->toBe(1);
});
/* ---------- R2 : journée dans la période du stage ---------- */

test('R2 : une journée dans la période est acceptée, bornes incluses', function (string $date) {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide(['worked_on' => $date]))
        ->assertSessionHasNoErrors();

    expect($this->stage->entries()->count())->toBe(1);
})->with([
    'premier jour du stage' => '2026-03-02',
    'dernier jour du stage' => '2026-03-27',
    'milieu du stage' => '2026-03-10',
]);

test('R2 : une journée hors de la période est refusée', function (string $date) {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide(['worked_on' => $date]))
        ->assertSessionHasErrors('worked_on');

    expect(JournalEntry::count())->toBe(0);
})->with([
    'veille du début' => '2026-03-01',
    'lendemain de la fin' => '2026-03-28',
    'année précédente' => '2025-03-10',
]);

/* ---------- R3 : une entrée par jour ---------- */

test('R3 : une deuxième entrée pour le même jour est refusée', function () {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide(['hours' => 6]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide(['hours' => 8]))
        ->assertSessionHasErrors('worked_on');

    expect($this->stage->entries()->count())->toBe(1)
        ->and($this->stage->entries()->first()->hours)->toBe('6.00');
});

test('R3 : le doublon est aussi détecté pour une entrée créée ailleurs (factory)', function () {
    JournalEntry::factory()->for($this->stage)->create(['worked_on' => '2026-03-10']);

    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide(['worked_on' => '2026-03-10']))
        ->assertSessionHasErrors('worked_on');

    expect($this->stage->entries()->count())->toBe(1);
});

test('R3 : le même jour est autorisé pour un autre étudiant', function () {
    $autre = User::factory()->intern()->create();
    $autreStage = Internship::factory()
        ->for($autre, 'intern')
        ->signed()
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);
    JournalEntry::factory()->for($this->stage)->create(['worked_on' => '2026-03-10']);

    $this->actingAs($autre)
        ->post(route('intern.entries.store', $autreStage), journeeValide(['worked_on' => '2026-03-10']))
        ->assertSessionHasNoErrors();

    expect($autreStage->entries()->count())->toBe(1);
});

/* ---------- Validation des champs ---------- */

test('les champs invalides sont refusés', function (string $champ, mixed $valeur) {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), journeeValide([$champ => $valeur]))
        ->assertSessionHasErrors($champ);

    expect(JournalEntry::count())->toBe(0);
})->with([
    'date absente' => ['worked_on', ''],
    'date mal formatée' => ['worked_on', '10/03/2026'],
    'zéro heure' => ['hours', 0],
    'plus de 24 heures' => ['hours', 24.5],
    'lieu inconnu' => ['location', 'ailleurs'],
    'tâches vides' => ['tasks', ''],
]);
