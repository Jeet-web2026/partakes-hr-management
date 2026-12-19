<?php

namespace App\Enums;

enum OfficeLevel: int
{
    case Global = 1;

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Primary'
        };
    }
}
