<?php

namespace App\Mail;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerTicketStatusChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly string $ticketCode,
        public readonly string $ticketSubject,
        public readonly TicketStatus $status,
        public readonly ?ClosedByType $closedByType,
        public readonly string $ticketUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->ticketCode}] Status Ticket: {$this->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-ticket-status-changed',
        );
    }
}
