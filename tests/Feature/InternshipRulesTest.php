<?php

use App\Models\User;

beforeEach(function () {
    $this->superviseur = User::factory()->supervisor()->create();
    $this->etudiant = User::factory()->intern()->create();
    $this->stage = [
        'user_id' => $this->etudiant->id,
        'company_name' => 'Studio Brabant Web',
        'mentor_name' => 'Caroline Thiry',
        'mentor_email' => 'caroline@studio.test',
        'mentor_phone' => '010 00 00 00',
        'starts_on' => '2027-04-12',
    ];
});

test('R4 accepté : un stage qui finit le 30 avril', function () {
    $this->actingAs($this->superviseur)
        ->post(route('supervisor.internships.store'), [...$this->stage, 'ends_on' => '2027-04-30'])
        ->assertSessionHasNoErrors();

    expect($this->etudiant->internship()->exists())->toBeTrue();
});

test('R4 refusé : le stage de Pauline qui finit le 7 mai', function () {
    $this->actingAs($this->superviseur)
        ->post(route('supervisor.internships.store'), [...$this->stage, 'ends_on' => '2027-05-07'])
        ->assertSessionHasErrors(['ends_on' => 'Le stage doit se terminer avant le 1er mai.']);

    expect($this->etudiant->internship()->exists())->toBeFalse();
});
