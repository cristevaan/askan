<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingForCustomer = 'waiting_for_customer';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function isActive(): bool
    {
        return $this !== self::Closed;
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Open->value,
            self::InProgress->value,
            self::WaitingForCustomer->value,
            self::Resolved->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::WaitingForCustomer => 'Waiting for Customer',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::InProgress => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::WaitingForCustomer => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Resolved => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Closed => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
