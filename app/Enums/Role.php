<?php

namespace App\Enums;

enum Role: string
{
    case Supervisor = 'supervisor';
    case Intern = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::Supervisor => 'Superviseur',
            self::Intern => 'Étudiant',
        };
    }
}
