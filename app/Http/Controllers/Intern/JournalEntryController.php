<?php

namespace App\Http\Controllers\Intern;

use App\Enums\Location;
use App\Http\Controllers\Controller;
use App\Http\Requests\Journal\StoreJournalEntryRequest;
use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Journal de stage de l'étudiant (routes protégées par role:intern). */
class JournalEntryController extends Controller
{
    /** « Mon journal » : les journées de l'étudiant, la plus récente en premier. */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $internship = $user->internship;

        return Inertia::render('journal/Index', [
            'internship' => $internship?->toSummary(),
            'entries' => $internship
                ? $internship->entries()
                    ->orderByDesc('worked_on')
                    ->get()
                    ->map(fn (JournalEntry $entry) => $entry->toRow())
                    ->values()
                    ->all()
                : [],
            'totalHours' => $internship ? (float) $internship->entries()->sum('hours') : 0.0,
            'createUrl' => route('intern.entries.create', absolute: false),
        ]);
    }

    /** « Encoder une journée » : formulaire. */
    public function create(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $internship = $user->internship;

        if (! $internship) {
            return to_route('intern.journal.index');
        }

        return Inertia::render('journal/Create', [
            'internship' => $internship->toSummary(),
            'storeUrl' => route('intern.entries.store', $internship, false),
            'journalUrl' => route('intern.journal.index', absolute: false),
            'locations' => collect(Location::cases())
                ->map(fn (Location $location) => ['value' => $location->value, 'label' => $location->label()])
                ->all(),
        ]);
    }

    /** Les règles R1, R2 et R3 sont dans StoreJournalEntryRequest. */
    public function store(StoreJournalEntryRequest $request, Internship $internship): RedirectResponse
    {
        $internship->entries()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Journée encodée.']);

        return to_route('intern.journal.index');
    }

    public function update(Request $request, JournalEntry $entry): RedirectResponse
    {
        Gate::authorize('update', $entry);

        $entry->update($request->validate([
            'hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'location' => ['required', Rule::enum(Location::class)],
            'tasks' => ['required', 'string', 'max:5000'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Journée modifiée.']);

        return to_route('intern.journal.index');
    }

    public function destroy(JournalEntry $entry): RedirectResponse
    {
        Gate::authorize('delete', $entry);

        $entry->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Journée supprimée.']);

        return to_route('intern.journal.index');
    }
}
