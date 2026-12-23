<?php

namespace App\Enums;

enum InternalPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Normal => 'Normal',
            self::High => 'High',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            self::Normal => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            self::High => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
