<?php

use App\Models\Internship;
use App\Models\JournalEntry;

test('un visiteur non connecté est renvoyé vers la connexion pour chaque action', function (string $method, string $route) {
    $stage = Internship::factory()->create();
    $entry = JournalEntry::factory()->for($stage)->create();

    $url = match ($route) {
        'supervisor.interns.store', 'supervisor.internships.store' => route($route),
        'supervisor.internships.sign', 'intern.entries.store' => route($route, $stage),
        default => route($route, $entry),
    };

    $this->call($method, $url)->assertRedirect(route('login'));
})->with([
    'créer un étudiant' => ['POST', 'supervisor.interns.store'],
    'créer un stage' => ['POST', 'supervisor.internships.store'],
    'signer la convention' => ['PATCH', 'supervisor.internships.sign'],
    'encoder des heures' => ['POST', 'intern.entries.store'],
    'modifier une journée' => ['PATCH', 'intern.entries.update'],
    'supprimer une journée' => ['DELETE', 'intern.entries.destroy'],
]);

test('l\'inscription publique n\'existe plus', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@x.be', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertNotFound();
});
