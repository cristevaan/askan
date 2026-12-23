<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_post_followup_message_on_active_ticket_even_when_quota_is_full(): void
    {
        $customer = User::factory()->create(['active_ticket_quota' => 1]);
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'last_message_at' => now()->subHour(),
            'last_message_by_role' => UserRole::Admin,
            'customer_last_read_at' => now()->subMinutes(30),
        ]);

        $ticket->messages()->create([
            'user_id' => $customer->id,
            'sender_role' => UserRole::Customer,
            'body' => 'Pesan pembuka awal.',
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        $this->travelTo(now()->addMinutes(10));
        $expectedTime = now()->copy();

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => 'Ini **balasan** lanjutan <script>alert("xss")</script>.',
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('status');

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertSame(UserRole::Customer, $ticket->last_message_by_role);
        $this->assertEquals($expectedTime->timestamp, $ticket->last_message_at?->timestamp);
        $this->assertEquals($expectedTime->timestamp, $ticket->customer_last_read_at?->timestamp);
        $this->assertCount(2, $ticket->messages);

        $reply = $ticket->messages->last();
        $this->assertSame($customer->id, $reply->user_id);
        $this->assertSame(UserRole::Customer, $reply->sender_role);

        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('<strong>balasan</strong>', false)
            ->assertDontSee('<script>', false)
            ->assertSee('name="body"', false)
            ->assertDontSee('internal_priority', false);
    }

    public function test_customer_reply_requires_non_empty_text_with_bahasa_indonesia_error(): void
    {
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->from(route('tickets.show', $ticket))
            ->post(route('tickets.messages.store', $ticket), [
                'body' => '   ',
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHasErrors(['body' => 'Isi balasan Message wajib diisi.']);

        $this->assertDatabaseCount('ticket_messages', 0);
    }

    public function test_customer_reply_auto_transitions_waiting_and_resolved_statuses(): void
    {
        $customer = User::factory()->create(['active_ticket_quota' => 4]);
        $category = Category::factory()->create();

        $waitingTicket = Ticket::factory()->status(TicketStatus::WaitingForCustomer)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $waitingTicket), [
                'body' => 'Berikut detail tambahan yang diminta.',
            ])
            ->assertRedirect(route('tickets.show', $waitingTicket));

        $this->assertSame(TicketStatus::InProgress, $waitingTicket->refresh()->status);

        $resolvedTicket = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => now()->subDays(2),
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $resolvedTicket), [
                'body' => 'Maaf, kendala masih terjadi saat saya coba ulang.',
            ])
            ->assertRedirect(route('tickets.show', $resolvedTicket));

        $resolvedTicket->refresh();
        $this->assertSame(TicketStatus::Open, $resolvedTicket->status);
        $this->assertNull($resolvedTicket->resolved_at);

        $openTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $openTicket), [
                'body' => 'Info tambahan selagi masih Open.',
            ])
            ->assertRedirect(route('tickets.show', $openTicket));

        $this->assertSame(TicketStatus::Open, $openTicket->refresh()->status);
    }

    public function test_customer_can_confirm_close_on_active_ticket_and_immediately_free_quota(): void
    {
        $customer = User::factory()->create(['active_ticket_quota' => 1]);
        $category = Category::factory()->create();

        foreach ([
            TicketStatus::Open,
            TicketStatus::InProgress,
            TicketStatus::WaitingForCustomer,
            TicketStatus::Resolved,
        ] as $status) {
            $ticket = Ticket::factory()->status($status)->create([
                'user_id' => $customer->id,
                'category_id' => $category->id,
            ]);

            $this->actingAs($customer)
                ->get(route('tickets.show', $ticket))
                ->assertOk()
                ->assertSee('Konfirmasi Selesai (Close)', false)
                ->assertSee(route('tickets.close', $ticket), false);

            $closeTime = now()->copy();
            $this->actingAs($customer)
                ->post(route('tickets.close', $ticket))
                ->assertRedirect(route('tickets.show', $ticket))
                ->assertSessionHas('status');

            $ticket->refresh();
            $this->assertSame(TicketStatus::Closed, $ticket->status);
            $this->assertSame(ClosedByType::Customer, $ticket->closed_by_type);
            $this->assertNotNull($ticket->closed_at);
            $this->assertEquals($closeTime->timestamp, $ticket->closed_at->timestamp);
        }

        // Quota is now completely free (0 / 1), so Customer can immediately open a new Ticket.
        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Ticket baru setelah Konfirmasi Selesai',
                'body' => 'Membuka Ticket baru.',
            ])
            ->assertRedirect();

        $this->assertSame(5, Ticket::query()->where('user_id', $customer->id)->count());
    }

    public function test_closed_ticket_is_read_only_and_rejects_replies_and_close_attempts(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $closedTicket = Ticket::factory()->status(TicketStatus::Closed)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'closed_by_type' => ClosedByType::Customer,
            'closed_at' => now()->subHour(),
        ]);

        $this->actingAs($customer)
            ->get(route('tickets.show', $closedTicket))
            ->assertOk()
            ->assertSee('Ticket ini sudah berstatus', false)
            ->assertSee('Closed', false)
            ->assertSee('buat Ticket baru', false)
            ->assertSee('Ditutup oleh Customer', false)
            ->assertSee('WIB', false)
            ->assertDontSee('name="body"', false)
            ->assertDontSee('Konfirmasi Selesai (Close)', false)
            ->assertDontSee('internal_priority', false);

        $this->actingAs($customer)
            ->from(route('tickets.show', $closedTicket))
            ->post(route('tickets.messages.store', $closedTicket), [
                'body' => 'Coba balas ke Ticket Closed.',
            ])
            ->assertRedirect(route('tickets.show', $closedTicket))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('ticket_messages', 0);

        $this->actingAs($customer)
            ->from(route('tickets.show', $closedTicket))
            ->post(route('tickets.close', $closedTicket))
            ->assertRedirect(route('tickets.show', $closedTicket))
            ->assertSessionHasErrors('status');

        $this->assertSame(TicketStatus::Closed, $closedTicket->refresh()->status);
    }

    public function test_anti_idor_and_append_only_enforcement_for_messages_and_tickets(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);
        $message = $ticket->messages()->create([
            'user_id' => $owner->id,
            'sender_role' => UserRole::Customer,
            'body' => 'Pesan permanen.',
        ]);

        // Anti-IDOR: another Customer cannot reply or close.
        $this->actingAs($stranger)
            ->post(route('tickets.messages.store', $ticket), ['body' => 'Nyusup'])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('tickets.close', $ticket))
            ->assertForbidden();

        $this->assertCount(1, $ticket->refresh()->messages);
        $this->assertSame(TicketStatus::Open, $ticket->status);

        // Append-only: no edit/delete endpoints for Messages; no Customer delete endpoint for Tickets.
        $this->actingAs($owner)
            ->patch("/tickets/{$ticket->ticket_code}/messages/{$message->id}", ['body' => 'Diubah'])
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete("/tickets/{$ticket->ticket_code}/messages/{$message->id}")
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete("/tickets/{$ticket->ticket_code}")
            ->assertStatus(405);

        $this->assertDatabaseHas('ticket_messages', [
            'id' => $message->id,
            'body' => 'Pesan permanen.',
        ]);
        $this->assertNull($ticket->refresh()->deleted_at);
    }
}
