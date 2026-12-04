<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if ($user->isSupervisor()) {
            return Inertia::render('Dashboard', [
                'role' => $user->role->value,
                'interns' => User::query()
                    ->where('role', 'intern')
                    ->with('internship')
                    ->orderBy('name')
                    ->get(),
            ]);
        }

        $internship = $user->internship()->with(['entries' => fn ($q) => $q->orderByDesc('worked_on')])->first();

        return Inertia::render('Dashboard', [
            'role' => $user->role->value,
            'internship' => $internship,
            'totalHours' => (float) ($internship?->entries->sum('hours') ?? 0),
        ]);
    }
}
