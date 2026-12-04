<?php

namespace App\Policies;

use App\Enums\AgreementStatus;
use App\Models\Internship;
use App\Models\User;

class InternshipPolicy
{
    /** Liste de tous les stages : superviseurs uniquement. */
    public function viewAny(User $user): bool
    {
        return $user->isSupervisor();
    }

    /** Un superviseur voit tout ; un étudiant ne voit que son propre stage. */
    public function view(User $user, Internship $internship): bool
    {
        return $user->isSupervisor() || $internship->user_id === $user->id;
    }

    /** Créer un stage pour un étudiant : superviseurs uniquement. */
    public function create(User $user): bool
    {
        return $user->isSupervisor();
    }

    /** Modifier un stage : superviseurs uniquement. */
    public function update(User $user, Internship $internship): bool
    {
        return $user->isSupervisor();
    }

    /** Signer la convention : superviseurs uniquement, et une seule fois. */
    public function sign(User $user, Internship $internship): bool
    {
        return $user->isSupervisor()
            && $internship->agreement_status === AgreementStatus::Pending;
    }
}
