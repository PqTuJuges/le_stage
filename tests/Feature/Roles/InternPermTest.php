<?php

use App\Enums\AgreementStatus;
use App\Enums\Role;
use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;

beforeEach(function () {
    $this->etudiant = User::factory()->intern()->create();
    $this->stage = Internship::factory()->for($this->etudiant, 'intern')->signed()->create();
    $this->jour = now()->startOfMonth()->addDays(2)->toDateString();
});

/* ---------- Actions autorisées ---------- */

test('un étudiant peut encoder ses heures sur son propre stage', function () {
    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $this->stage), [
            'worked_on' => $this->jour,
            'hours' => 7.5,
            'location' => 'remote',
            'tasks' => 'Développement',
        ])
        ->assertRedirect(route('intern.journal.index'));

    expect($this->stage->entries()->count())->toBe(1);
});

test('un étudiant peut modifier et supprimer ses propres journées', function () {
    $entry = JournalEntry::factory()->for($this->stage)->create(['hours' => 5]);

    $this->actingAs($this->etudiant)
        ->patch(route('intern.entries.update', $entry), [
            'hours' => 6, 'location' => 'on_site', 'tasks' => 'Mis à jour',
        ])->assertRedirect(route('intern.journal.index'));
    expect($entry->fresh()->hours)->toBe('6.00');

    $this->actingAs($this->etudiant)
        ->delete(route('intern.entries.destroy', $entry))
        ->assertRedirect(route('intern.journal.index'));
    expect(JournalEntry::count())->toBe(0);
});

test('un étudiant voit son tableau de bord', function () {
    $this->actingAs($this->etudiant)->get(route('dashboard'))->assertOk();
});

/* ---------- Actions interdites à l'étudiant ---------- */

test('un étudiant ne peut pas créer de compte étudiant', function () {
    $this->actingAs($this->etudiant)
        ->post(route('supervisor.interns.store'), [
            'name' => 'Intrus',
            'email' => 'intrus@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertForbidden();

    expect(User::where('email', 'intrus@example.com')->exists())->toBeFalse();
});

test('un étudiant ne peut pas créer de stage', function () {
    $autre = User::factory()->intern()->create();

    $this->actingAs($this->etudiant)
        ->post(route('supervisor.internships.store'), [
            'user_id' => $autre->id,
            'company_name' => 'ACME',
            'mentor_name' => 'X',
            'mentor_email' => 'x@acme.test',
            'mentor_phone' => '0',
            'starts_on' => '2026-02-01',
            'ends_on' => '2026-03-01',
        ])
        ->assertForbidden();

    expect($autre->internship()->exists())->toBeFalse();
});

test('un étudiant ne peut pas signer la convention de son propre stage', function () {
    // Le beforeEach crée un stage signé : on le remet en attente pour ce test.
    $this->stage->update(['agreement_status' => AgreementStatus::Pending, 'agreement_signed_at' => null]);

    $this->actingAs($this->etudiant)
        ->patch(route('supervisor.internships.sign', $this->stage))
        ->assertForbidden();

    expect($this->stage->fresh()->agreement_status)->toBe(AgreementStatus::Pending);
});

test('un étudiant ne peut pas encoder d\'heures sur le stage d\'un autre étudiant', function () {
    $autreStage = Internship::factory()->signed()->create();

    $this->actingAs($this->etudiant)
        ->post(route('intern.entries.store', $autreStage), [
            'worked_on' => $this->jour,
            'hours' => 8,
            'location' => 'on_site',
            'tasks' => 'Tâches',
        ])
        ->assertForbidden();

    expect($autreStage->entries()->count())->toBe(0);
});

test('un étudiant ne peut pas modifier la journée d\'un autre étudiant', function () {
    $entry = JournalEntry::factory()->create(['hours' => 5]);

    $this->actingAs($this->etudiant)
        ->patch(route('intern.entries.update', $entry), [
            'hours' => 9, 'location' => 'remote', 'tasks' => 'Piratage',
        ])
        ->assertForbidden();

    expect($entry->fresh()->hours)->toBe('5.00');
});

test('un étudiant ne peut pas supprimer la journée d\'un autre étudiant', function () {
    $entry = JournalEntry::factory()->create();

    $this->actingAs($this->etudiant)
        ->delete(route('intern.entries.destroy', $entry))
        ->assertForbidden();

    expect(JournalEntry::count())->toBe(1);
});

test('un étudiant ne peut pas se donner le rôle de superviseur via son profil', function () {
    $this->actingAs($this->etudiant)
        ->patch(route('profile.update'), [
            'name' => $this->etudiant->name,
            'email' => $this->etudiant->email,
            'role' => 'supervisor',
        ]);

    expect($this->etudiant->fresh()->role)->toBe(Role::Intern);
});
