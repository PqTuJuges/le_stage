<?php

namespace App\Policies;

use App\Models\Internship;
use App\Models\JournalEntry;
use App\Models\User;

class JournalEntryPolicy
{
    /** Encoder une journée : uniquement l'étudiant titulaire du stage. */
    public function create(User $user, Internship $internship): bool
    {
        return $user->isIntern() && $internship->user_id === $user->id;
    }

    /** Modifier une journée : uniquement l'étudiant qui l'a encodée. */
    public function update(User $user, JournalEntry $entry): bool
    {
        return $user->isIntern() && $entry->internship->user_id === $user->id;
    }

    public function delete(User $user, JournalEntry $entry): bool
    {
        return $this->update($user, $entry);
    }
}
