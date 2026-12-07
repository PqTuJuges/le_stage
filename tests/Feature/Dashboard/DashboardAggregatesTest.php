<?php

use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/* ---------- Tableau de bord superviseur ---------- */

test('le tableau de bord du superviseur agrège les stages et les heures', function () {
    $periode = ['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27'];

    // A : convention signée, 2 journées (15,5 h)
    $stageA = Internship::factory()->for(User::factory()->intern(), 'intern')->signed()->create($periode);
    JournalEntry::factory()->for($stageA)->create(['worked_on' => '2026-03-03', 'hours' => 7.5]);
    JournalEntry::factory()->for($stageA)->create(['worked_on' => '2026-03-09', 'hours' => 8]);

    // B : convention en attente, aucune journée
    $stageB = Internship::factory()->for(User::factory()->intern(), 'intern')->create($periode);

    // C : étudiant sans stage
    User::factory()->intern()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.interns', 3)
            ->where('stats.withoutInternship', 1)
            ->where('stats.signed', 1)
            ->where('stats.pending', 1)
            ->where('stats.totalHours', 15.5)
            ->has('internships', 2)
            ->where('internships.0.entriesCount', 2)
            ->where('internships.0.hours', 15.5)
            ->where('internships.0.lastEntryOn', '2026-03-09')
            ->where('internships.0.signUrl', null)
            ->where('internships.1.entriesCount', 0)
            ->where('internships.1.hours', 0.0)
            ->where('internships.1.lastEntryOn', null)
            ->where('internships.1.signUrl', route('supervisor.internships.sign', $stageB, false))
        );
});

test('le tableau de bord du superviseur est vide sans données', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.interns', 0)
            ->where('stats.totalHours', 0.0)
            ->has('internships', 0)
        );
});

/* ---------- Tableau de bord étudiant ---------- */

test('le tableau de bord de l\'étudiant agrège ses propres heures uniquement', function () {
    $etudiant = User::factory()->intern()->create();
    $stage = Internship::factory()->for($etudiant, 'intern')->signed()
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);
    JournalEntry::factory()->for($stage)->create(['worked_on' => '2026-03-03', 'hours' => 7.5]);
    JournalEntry::factory()->for($stage)->create(['worked_on' => '2026-03-05', 'hours' => 8]);
    JournalEntry::factory()->create(['worked_on' => '2026-03-04', 'hours' => 4]); // autre étudiant

    $this->actingAs($etudiant)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.entriesCount', 2)
            ->where('stats.totalHours', 15.5)
            ->where('stats.lastEntryOn', '2026-03-05')
            ->where('internship.agreementSigned', true)
            ->has('recentEntries', 2)
        );
});

test('le tableau de bord de l\'étudiant ne liste que les 5 dernières journées', function () {
    $etudiant = User::factory()->intern()->create();
    $stage = Internship::factory()->for($etudiant, 'intern')->signed()
        ->create(['starts_on' => '2026-03-02', 'ends_on' => '2026-03-27']);

    foreach (range(2, 7) as $jour) {
        JournalEntry::factory()->for($stage)->create(['worked_on' => '2026-03-0'.$jour]);
    }

    $this->actingAs($etudiant)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.entriesCount', 6)
            ->has('recentEntries', 5)
            ->where('recentEntries.0.workedOn', '2026-03-07')
        );
});

test('le tableau de bord de l\'étudiant sans stage affiche des totaux à zéro', function () {
    $this->actingAs(User::factory()->intern()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('internship', null)
            ->where('stats.entriesCount', 0)
            ->where('stats.totalHours', 0.0)
            ->where('stats.lastEntryOn', null)
        );
});
