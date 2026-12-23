<?php

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('askan:auto-close-resolved')]
#[Description('Tutup otomatis Ticket berstatus Resolved yang tidak dibalas selama 7 hari (168 jam)')]
class AutoCloseResolvedTicketsCommand extends Command
{
    public function handle(TicketService $ticketService): int
    {
        $closedCount = $ticketService->autoCloseResolvedTickets();

        $this->info("{$closedCount} Ticket Resolved berhasil ditutup otomatis.");

        return self::SUCCESS;
    }
}
