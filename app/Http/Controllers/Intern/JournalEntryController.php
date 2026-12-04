<?php

namespace App\Http\Controllers\Intern;

use App\Enums\Location;
use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\JournalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Encodage des heures de stage par l'étudiant. */
class JournalEntryController extends Controller
{
    public function store(Request $request, Internship $internship): RedirectResponse
    {
        Gate::authorize('create', [JournalEntry::class, $internship]);

        $data = $request->validate([
            'worked_on' => [
                'required', 'date',
                'after_or_equal:'.$internship->starts_on->toDateString(),
                'before_or_equal:'.$internship->ends_on->toDateString(),
                Rule::unique('journal_entries', 'worked_on')->where('internship_id', $internship->id),
            ],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'location' => ['required', Rule::enum(Location::class)],
            'tasks' => ['required', 'string', 'max:5000'],
        ]);

        $internship->entries()->create($data);

        return to_route('dashboard')->with('success', 'Journée encodée.');
    }

    public function update(Request $request, JournalEntry $entry): RedirectResponse
    {
        Gate::authorize('update', $entry);

        $entry->update($request->validate([
            'hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'location' => ['required', Rule::enum(Location::class)],
            'tasks' => ['required', 'string', 'max:5000'],
        ]));

        return to_route('dashboard')->with('success', 'Journée modifiée.');
    }

    public function destroy(JournalEntry $entry): RedirectResponse
    {
        Gate::authorize('delete', $entry);

        $entry->delete();

        return to_route('dashboard')->with('success', 'Journée supprimée.');
    }
}
