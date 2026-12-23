<?php

namespace Database\Factories;

use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $now = now();

        return [
            'ticket_code' => null,
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'subject' => fake()->sentence(5),
            'status' => TicketStatus::Open,
            'internal_priority' => InternalPriority::Normal,
            'service_tier' => ServiceTier::Standard,
            'resolved_at' => null,
            'closed_at' => null,
            'closed_by_type' => null,
            'admin_last_read_at' => null,
            'customer_last_read_at' => $now,
            'admin_reply_notified_at' => null,
            'customer_reply_notified_at' => null,
            'last_message_at' => $now,
            'last_message_by_role' => UserRole::Customer,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Ticket $ticket): void {
            if ($ticket->ticket_code === null) {
                $ticket->timestamps = false;
                $ticket->forceFill([
                    'ticket_code' => Ticket::formatCode($ticket->id),
                ])->saveQuietly();
                $ticket->timestamps = true;
            }
        });
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'resolved_at' => $status === TicketStatus::Resolved ? now() : null,
            'closed_at' => $status === TicketStatus::Closed ? now() : null,
        ]);
    }
}
