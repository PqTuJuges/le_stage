<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

test('O5 : le scan PDF de la convention est enregistré avec le stage', function () {
    Storage::fake('local');

    $this->actingAs($this->superviseur)
        ->post(route('supervisor.internships.store'), [
            ...$this->stage,
            'ends_on' => '2027-04-30',
            'agreement_file' => UploadedFile::fake()->create('convention.pdf', 200, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $stage = $this->etudiant->internship;
    expect($stage->agreement_file)->toStartWith('conventions/');
    Storage::disk('local')->assertExists($stage->agreement_file);
});

test('O5 : un fichier qui n\'est pas un PDF est refusé', function () {
    Storage::fake('local');

    $this->actingAs($this->superviseur)
        ->post(route('supervisor.internships.store'), [
            ...$this->stage,
            'ends_on' => '2027-04-30',
            'agreement_file' => UploadedFile::fake()->image('photo.jpg'),
        ])
        ->assertSessionHasErrors('agreement_file');

    expect($this->etudiant->internship()->exists())->toBeFalse();
});
