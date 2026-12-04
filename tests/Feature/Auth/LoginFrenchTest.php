<?php

use App\Models\User;

test('la page de connexion s\'affiche en français', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/Login'));
});

test('un mauvais mot de passe renvoie un message d\'erreur en français', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'faux'])
        ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent pas à nos enregistrements.']);
});

test('un superviseur et un étudiant arrivent sur le tableau de bord après connexion', function (string $etat) {
    $user = User::factory()->{$etat}()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
})->with(['supervisor', 'intern']);
