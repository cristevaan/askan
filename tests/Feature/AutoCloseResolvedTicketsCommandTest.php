<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoCloseResolvedTicketsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_auto_closes_only_non_deleted_resolved_tickets_at_or_past_168_hours(): void
    {
        $customer = User::factory()->create(['active_ticket_quota' => 10]);
        $category = Category::factory()->create();
        $baseTime = now()->startOfSecond();
        $this->travelTo($baseTime);

        $exactlyDue = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => $baseTime->copy()->subHours(168),
        ]);

        $overdue = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => $baseTime->copy()->subHours(200),
        ]);

        $almostDue = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => $baseTime->copy()->subHours(168)->addSecond(),
        ]);

        $reopened = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => $baseTime->copy()->subHours(160),
        ]);
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $reopened), [
                'body' => 'Kendala masih muncul.',
            ])
            ->assertRedirect();

        $spamOverdue = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => $baseTime->copy()->subHours(300),
        ]);
        $spamOverdue->delete();

        $stillInProgress = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        $originalAdminClosedAt = $baseTime->copy()->subHours(250);
        $alreadyClosedByAdmin = Ticket::factory()->status(TicketStatus::Closed)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'closed_by_type' => ClosedByType::Admin,
            'closed_at' => $originalAdminClosedAt,
        ]);

        $this->artisan('askan:auto-close-resolved')
            ->expectsOutputToContain('2 Ticket Resolved berhasil ditutup otomatis.')
            ->assertExitCode(0);

        foreach ([$exactlyDue, $overdue] as $closedTicket) {
            $closedTicket->refresh();
            $this->assertSame(TicketStatus::Closed, $closedTicket->status);
            $this->assertSame(ClosedByType::System, $closedTicket->closed_by_type);
            $this->assertEquals($baseTime->timestamp, $closedTicket->closed_at?->timestamp);
        }

        $this->assertSame(TicketStatus::Resolved, $almostDue->refresh()->status);
        $this->assertNull($almostDue->closed_at);

        $this->assertSame(TicketStatus::Open, $reopened->refresh()->status);
        $this->assertNull($reopened->resolved_at);
        $this->assertNull($reopened->closed_at);

        $spamOverdue->refresh();
        $this->assertSame(TicketStatus::Resolved, $spamOverdue->status);
        $this->assertNull($spamOverdue->closed_at);
        $this->assertNotNull($spamOverdue->deleted_at);

        $this->assertSame(TicketStatus::InProgress, $stillInProgress->refresh()->status);

        $alreadyClosedByAdmin->refresh();
        $this->assertSame(ClosedByType::Admin, $alreadyClosedByAdmin->closed_by_type);
        $this->assertEquals($originalAdminClosedAt->timestamp, $alreadyClosedByAdmin->closed_at?->timestamp);
    }

    public function test_auto_close_command_closes_ticket_after_traveling_168_hours_forward(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => now(),
        ]);

        $this->travel(167)->hours();
        $this->artisan('askan:auto-close-resolved')->assertExitCode(0);
        $this->assertSame(TicketStatus::Resolved, $ticket->refresh()->status);

        $this->travel(1)->hour();
        $this->artisan('askan:auto-close-resolved')->assertExitCode(0);
        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertSame(ClosedByType::System, $ticket->closed_by_type);
    }

    public function test_auto_close_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(
            fn ($item) => str_contains((string) $item->command, 'askan:auto-close-resolved')
        );

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }
}
