<?php

use App\Enums\AgreementStatus;
use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;

beforeEach(function () {
    $this->supervisor = User::factory()->supervisor()->create();
});

/* ---------- Actions autorisées ---------- */

test('un superviseur peut créer un compte étudiant', function () {
    $this->actingAs($this->supervisor)
        ->post(route('supervisor.interns.store'), [
            'name' => 'Nouvel Étudiant',
            'email' => 'nouveau@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('supervisor.internships.create'));

    $etudiant = User::firstWhere('email', 'nouveau@example.com');
    expect($etudiant->isIntern())->toBeTrue()
        ->and($etudiant->hasVerifiedEmail())->toBeTrue();
});

test('un superviseur peut créer un stage pour un étudiant', function () {
    $etudiant = User::factory()->intern()->create();

    $this->actingAs($this->supervisor)
        ->post(route('supervisor.internships.store'), [
            'user_id' => $etudiant->id,
            'company_name' => 'ACME',
            'mentor_name' => 'Maître de stage',
            'mentor_email' => 'maitre@acme.test',
            'mentor_phone' => '0470 00 00 00',
            'starts_on' => '2026-02-01',
            'ends_on' => '2026-03-01',
        ])
        ->assertRedirect(route('dashboard'));

    expect($etudiant->internship()->exists())->toBeTrue();
});

test('un superviseur peut signer la convention', function () {
    $stage = Internship::factory()->create();

    $this->actingAs($this->supervisor)
        ->patch(route('supervisor.internships.sign', $stage))
        ->assertRedirect(route('dashboard'));

    expect($stage->fresh()->agreement_status)->toBe(AgreementStatus::Signed)
        ->and($stage->fresh()->agreement_signed_at)->not->toBeNull();
});

test('un superviseur voit le tableau de bord des étudiants', function () {
    $this->actingAs($this->supervisor)->get(route('dashboard'))->assertOk();
});

/* ---------- Actions interdites au superviseur ---------- */

test('un superviseur ne peut pas encoder d\'heures de stage', function () {
    $stage = Internship::factory()->signed()->create();

    $this->actingAs($this->supervisor)
        ->post(route('intern.entries.store', $stage), [
            'worked_on' => now()->startOfMonth()->toDateString(),
            'hours' => 8,
            'location' => 'on_site',
            'tasks' => 'Tâches',
        ])
        ->assertForbidden();

    expect(JournalEntry::count())->toBe(0);
});

test('un superviseur ne peut pas modifier une journée encodée', function () {
    $entry = JournalEntry::factory()->create(['hours' => 5]);

    $this->actingAs($this->supervisor)
        ->patch(route('intern.entries.update', $entry), [
            'hours' => 8,
            'location' => 'remote',
            'tasks' => 'Modifié',
        ])
        ->assertForbidden();

    expect($entry->fresh()->hours)->toBe('5.00');
});

test('un superviseur ne peut pas supprimer une journée encodée', function () {
    $entry = JournalEntry::factory()->create();

    $this->actingAs($this->supervisor)
        ->delete(route('intern.entries.destroy', $entry))
        ->assertForbidden();

    expect(JournalEntry::count())->toBe(1);
});

test('un superviseur ne peut pas signer deux fois la même convention', function () {
    $stage = Internship::factory()->signed()->create();
    $dateInitiale = $stage->agreement_signed_at;

    $this->actingAs($this->supervisor)
        ->patch(route('supervisor.internships.sign', $stage))
        ->assertForbidden();

    expect($stage->fresh()->agreement_signed_at->equalTo($dateInitiale))->toBeTrue();
});
