<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Enums\Role;
use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord : tous les chiffres sont calculés par la base de données
 * (COUNT, SUM, MAX, GROUP BY), jamais en chargeant toutes les journées en mémoire.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        assert($user instanceof User);

        return $user->isSupervisor() ? $this->supervisor() : $this->intern($user);
    }

    private function supervisor(): Response
    {
        // 1 requête : nombre de conventions par statut (GROUP BY)
        $byStatus = Internship::query()
            ->toBase()
            ->selectRaw('agreement_status, count(*) as total')
            ->groupBy('agreement_status')
            ->pluck('total', 'agreement_status');

        // 1 requête : une ligne par stage avec COUNT / SUM / MAX des journées
        $internships = Internship::query()
            ->with('intern:id,name')
            ->withCount('entries')
            ->withSum('entries', 'hours')
            ->withMax('entries', 'worked_on')
            ->orderBy('id')
            ->get()
            ->map(fn (Internship $internship) => $this->internshipRow($internship))
            ->values()
            ->all();

        return Inertia::render('Dashboard', [
            'role' => Role::Supervisor->value,
            'stats' => [
                'interns' => User::query()->where('role', Role::Intern->value)->count(),
                'withoutInternship' => User::query()
                    ->where('role', Role::Intern->value)
                    ->doesntHave('internship')
                    ->count(),
                'pending' => (int) $byStatus->get(AgreementStatus::Pending->value, 0),
                'signed' => (int) $byStatus->get(AgreementStatus::Signed->value, 0),
                'totalHours' => (float) JournalEntry::query()->sum('hours'),
            ],
            'internships' => $internships,
        ]);
    }

    private function intern(User $user): Response
    {
        $internship = $user->internship;

        $last = $internship?->entries()->max('worked_on');

        return Inertia::render('Dashboard', [
            'role' => Role::Intern->value,
            'internship' => $internship?->toSummary(),
            'stats' => [
                'entriesCount' => $internship ? $internship->entries()->count() : 0,
                'totalHours' => $internship ? (float) $internship->entries()->sum('hours') : 0.0,
                'lastEntryOn' => $last ? Carbon::parse($last)->toDateString() : null,
            ],
            'recentEntries' => $internship
                ? $internship->entries()
                    ->orderByDesc('worked_on')
                    ->limit(5)
                    ->get()
                    ->map(fn (JournalEntry $entry) => $entry->toRow())
                    ->values()
                    ->all()
                : [],
            'journalUrl' => route('intern.journal.index', absolute: false),
            'createUrl' => route('intern.entries.create', absolute: false),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function internshipRow(Internship $internship): array
    {
        $last = $internship->getAttribute('entries_max_worked_on');

        return [
            ...$internship->toSummary(),
            'internName' => $internship->intern->name,
            'entriesCount' => (int) $internship->getAttribute('entries_count'),
            'hours' => (float) $internship->getAttribute('entries_sum_hours'),
            'lastEntryOn' => $last ? Carbon::parse($last)->toDateString() : null,
            'signUrl' => $internship->agreement_status === AgreementStatus::Pending
                ? route('supervisor.internships.sign', $internship, false)
                : null,
        ];
    }
}
