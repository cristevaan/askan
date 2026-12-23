<?php

namespace App\Enums;

enum ServiceTier: string
{
    case Standard = 'standard';
    case Priority = 'priority';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard',
            self::Priority => 'Priority / Fast-Track',
        };
    }
}
