<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Intern\JournalEntryController;
use App\Http\Controllers\Supervisor\InternController;
use App\Http\Controllers\Supervisor\InternshipController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Droits des superviseurs : comptes étudiants, stages, signature de la convention.
    Route::middleware('role:supervisor')->prefix('superviseur')->name('supervisor.')->group(function () {
        Route::get('etudiants/creer', [InternController::class, 'create'])->name('interns.create');
        Route::post('etudiants', [InternController::class, 'store'])->name('interns.store');
        Route::get('stages', [InternshipController::class, 'index'])->name('internships.index');
        Route::get('stages/creer', [InternshipController::class, 'create'])->name('internships.create');
        Route::post('stages', [InternshipController::class, 'store'])->name('internships.store');
        Route::patch('stages/{internship}/signer', [InternshipController::class, 'sign'])->name('internships.sign');
    });

    // Droits des étudiants : encodage des heures de stage.
    Route::middleware('role:intern')->prefix('etudiant')->name('intern.')->group(function () {
        Route::get('journal', [JournalEntryController::class, 'index'])->name('journal.index');
        Route::get('journal/encoder', [JournalEntryController::class, 'create'])->name('entries.create');
        Route::post('stages/{internship}/journees', [JournalEntryController::class, 'store'])->name('entries.store');
        Route::patch('journees/{entry}', [JournalEntryController::class, 'update'])->name('entries.update');
        Route::delete('journees/{entry}', [JournalEntryController::class, 'destroy'])->name('entries.destroy');
    });
});

Route::inertia('mentions-legales', 'public/Legal')->name('legal');
Route::inertia('a-propos', 'public/About')->name('about');

/*Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Admin routes (/stages, /stages/creer, stages/{id}, /stagiaires/creer, tableau-de-bord, )
});

Route::middleware('guest')->group(function () {
    // Guest routes (/connexion, /inscription, /mot-de-passe-oublie)
});
*/

require __DIR__.'/settings.php';
