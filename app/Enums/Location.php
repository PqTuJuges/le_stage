<?php

namespace App\Enums;

enum Location: string
{
    case OnSite = 'on_site';
    case Remote = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::OnSite => 'Sur place',
            self::Remote => 'À distance',
        };
    }
}
