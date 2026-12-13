<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\AgreementStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InternshipController extends Controller
{
    /** Liste de tous les stages (superviseurs), avec recherche. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Internship::class);

        $search = $request->string('search')->trim()->toString();
        $status = AgreementStatus::tryFrom($request->string('status')->toString());
        $sort = $request->string('sort')->toString();
        if (! in_array($sort, ['company_name', 'starts_on', 'ends_on', 'agreement_status'], true)) {
            $sort = 'starts_on';
        }
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        return Inertia::render('supervisor/Internships', [
            'internships' => Internship::query()
                ->with('intern')
                ->when($search, fn ($query) => $query->where(
                    fn ($q) => $q
                        ->where('company_name', 'like', "%{$search}%")
                        ->orWhereHas('intern', fn ($i) => $i->where('name', 'like', "%{$search}%"))
                ))
                ->when($status, fn ($query) => $query->where('agreement_status', $status))
                ->orderBy($sort, $direction)
                ->paginate(10)
                ->withQueryString(),
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'sort' => $sort, 'direction' => $direction],
        ]);
    }

    /** Formulaire « Nouveau stage » : seulement les étudiants qui n'ont pas encore de stage. */
    public function create(): Response
    {
        Gate::authorize('create', Internship::class);

        return Inertia::render('supervisor/InternshipCreate', [
            'interns' => User::query()
                ->where('role', Role::Intern)
                ->doesntHave('internship')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Internship::class);

        $data = $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', Role::Intern->value),
                Rule::unique('internships', 'user_id'),
            ],
            'company_name' => ['required', 'string', 'max:255'],
            'company_number' => ['nullable', 'string', 'max:255'],
            'mentor_name' => ['required', 'string', 'max:255'],
            'mentor_email' => ['required', 'email', 'max:255'],
            'mentor_phone' => ['required', 'string', 'max:50'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['bail', 'required', 'date', 'after_or_equal:starts_on', function (string $attribute, mixed $value, \Closure $fail): void {
                // R4 : un stage se termine avant le 1er mai (mai à août interdits).
                $mois = Carbon::parse((string) $value)->month;
                if ($mois >= 5 && $mois <= 8) {
                    $fail('Le stage doit se terminer avant le 1er mai.');
                }
            }],
            'already_employed' => ['boolean'],
            'agreement_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        // Scan de la convention : rangé dans storage/app/private/conventions (pas public).
        $fichier = $request->file('agreement_file');
        if ($fichier instanceof UploadedFile) {
            $data['agreement_file'] = $fichier->store('conventions');
        }

        Internship::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Stage créé.']);

        return to_route('dashboard');
    }

    /** Signature de la convention de stage. */
    public function sign(Internship $internship): RedirectResponse
    {
        Gate::authorize('sign', $internship);

        $internship->update([
            'agreement_status' => AgreementStatus::Signed,
            'agreement_signed_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Convention signée.']);

        return to_route('dashboard');
    }
}
