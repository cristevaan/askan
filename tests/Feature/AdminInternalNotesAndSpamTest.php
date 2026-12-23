<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketInternalNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInternalNotesAndSpamTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_can_create_read_update_and_delete_internal_notes_on_a_ticket(): void
    {
        $admin = $this->createAdmin();
        $ticket = Ticket::factory()->status(TicketStatus::Open)->create();
        $otherTicket = Ticket::factory()->status(TicketStatus::Open)->create();

        // Create
        $createResponse = $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->ticket_code}/notes", [
                'body' => 'Catatan awal: cek log server sebelum balas.',
            ]);

        $createResponse->assertRedirect("/admin/tickets/{$ticket->ticket_code}");
        $this->assertDatabaseHas('ticket_internal_notes', [
            'ticket_id' => $ticket->id,
            'admin_id' => $admin->id,
            'body' => 'Catatan awal: cek log server sebelum balas.',
        ]);

        // Read on Admin detail page
        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->ticket_code}")
            ->assertOk()
            ->assertSee('Internal Notes — Hanya Admin')
            ->assertSee('Catatan awal: cek log server sebelum balas.');

        $noteId = TicketInternalNote::query()->where('ticket_id', $ticket->id)->value('id');

        // Wrong ticket route binding returns 404 for update & delete
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$otherTicket->ticket_code}/notes/{$noteId}", [
                'body' => 'Percobaan lintas tiket',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete("/admin/tickets/{$otherTicket->ticket_code}/notes/{$noteId}")
            ->assertNotFound();

        $this->assertDatabaseHas('ticket_internal_notes', [
            'id' => $noteId,
            'body' => 'Catatan awal: cek log server sebelum balas.',
        ]);

        // Update
        $updateResponse = $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->ticket_code}/notes/{$noteId}", [
                'body' => 'Catatan diperbarui: bug terkonfirmasi di staging.',
            ]);

        $updateResponse->assertRedirect("/admin/tickets/{$ticket->ticket_code}");
        $this->assertDatabaseHas('ticket_internal_notes', [
            'id' => $noteId,
            'body' => 'Catatan diperbarui: bug terkonfirmasi di staging.',
        ]);

        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->ticket_code}")
            ->assertOk()
            ->assertSee('Catatan diperbarui: bug terkonfirmasi di staging.')
            ->assertDontSee('Catatan awal: cek log server sebelum balas.');

        // Empty body rejected (isolated in 'note' error bag)
        $this->actingAs($admin)
            ->from("/admin/tickets/{$ticket->ticket_code}")
            ->patch("/admin/tickets/{$ticket->ticket_code}/notes/{$noteId}", [
                'body' => '   ',
            ])
            ->assertRedirect("/admin/tickets/{$ticket->ticket_code}")
            ->assertSessionHasErrors('body', null, 'note');

        // Delete
        $deleteResponse = $this->actingAs($admin)
            ->delete("/admin/tickets/{$ticket->ticket_code}/notes/{$noteId}");

        $deleteResponse->assertRedirect("/admin/tickets/{$ticket->ticket_code}");
        $this->assertDatabaseMissing('ticket_internal_notes', ['id' => $noteId]);
    }

    public function test_invalid_internal_note_error_and_old_input_never_leak_into_public_reply_form(): void
    {
        $admin = $this->createAdmin();
        $ticket = Ticket::factory()->status(TicketStatus::Open)->create();
        $oversizedNote = 'RAHASIA-DRAFT-NOTE-'.str_repeat('x', 10005);

        $response = $this->actingAs($admin)
            ->from("/admin/tickets/{$ticket->ticket_code}")
            ->followingRedirects()
            ->post("/admin/tickets/{$ticket->ticket_code}/notes", [
                'body' => $oversizedNote,
            ]);

        $response->assertOk();
        $response->assertSee('Isi Internal Note maksimal 10.000 karakter.', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<textarea[^>]*id="body"[^>]*><\/textarea>/', $html);
        $this->assertStringNotContainsString('RAHASIA-DRAFT-NOTE-', $html);
    }

    public function test_customers_are_forbidden_from_note_spam_and_restore_routes_and_never_see_note_content(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
        ]);

        $secretNote = 'RAHASIA-INTERNAL-ADMIN-XYZ-999';
        $note = $ticket->internalNotes()->create([
            'admin_id' => $admin->id,
            'body' => $secretNote,
        ]);

        // All note, spam archive, and restore routes return 403 to Customers
        $this->actingAs($customer)
            ->post("/admin/tickets/{$ticket->ticket_code}/notes", ['body' => 'Hack note'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch("/admin/tickets/{$ticket->ticket_code}/notes/{$note->id}", ['body' => 'Hack edit'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete("/admin/tickets/{$ticket->ticket_code}/notes/{$note->id}")
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete("/admin/tickets/{$ticket->ticket_code}")
            ->assertForbidden();

        $this->actingAs($customer)
            ->post("/admin/tickets/{$ticket->ticket_code}/restore")
            ->assertForbidden();

        // Zero leakage on Customer ticket list and detail HTML
        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee($ticket->ticket_code)
            ->assertDontSee($secretNote)
            ->assertDontSee('Internal Notes');

        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->subject)
            ->assertDontSee($secretNote)
            ->assertDontSee('Internal Notes');
    }

    public function test_archiving_as_spam_hides_ticket_releases_quota_and_lists_it_in_spam_tab(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create(['is_active' => true]);
        $customer = User::factory()->create(['active_ticket_quota' => 1]);

        $spamTicket = Ticket::factory()->status(TicketStatus::WaitingForCustomer)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Promo pinjaman cepat spam',
            'last_message_by_role' => UserRole::Customer,
        ]);

        $note = $spamTicket->internalNotes()->create([
            'admin_id' => $admin->id,
            'body' => 'Indikasi kuat spam bot.',
        ]);

        $normalTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'subject' => 'Pertanyaan asli pengguna',
        ]);

        // Quota full before archiving
        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Ticket baru setelah spam',
                'body' => 'Apakah kuota saya sudah bebas?',
            ])
            ->assertSessionHasErrors('quota');

        // Admin archives as spam
        $this->actingAs($admin)
            ->delete(route('admin.tickets.destroy', $spamTicket))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSoftDeleted('tickets', ['id' => $spamTicket->id]);

        // Clear the Admin flash message to mirror a separate Customer browser session.
        session()->forget('status');

        // Disappears from Customer portal
        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertDontSee($spamTicket->ticket_code)
            ->assertSee('0 / 1');

        $this->actingAs($customer)
            ->get("/tickets/{$spamTicket->ticket_code}")
            ->assertNotFound();

        // Quota released immediately: Customer can now create a new Ticket
        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Ticket baru setelah spam',
                'body' => 'Sekarang kuota saya sudah bebas.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Excluded from Admin active tab; visible only in Spam tab
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($normalTicket->ticket_code)
            ->assertDontSee($spamTicket->ticket_code);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'spam']))
            ->assertOk()
            ->assertSee($spamTicket->ticket_code)
            ->assertSee('Restore')
            ->assertDontSee($normalTicket->ticket_code);

        // Search filter works on Spam tab
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'spam', 'q' => 'pinjaman cepat']))
            ->assertOk()
            ->assertSee($spamTicket->ticket_code);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'spam', 'q' => 'tidak-cocok-xyz']))
            ->assertOk()
            ->assertDontSee($spamTicket->ticket_code);

        // Admin can inspect trashed Ticket detail with Spam banner, Restore button, and read-only note
        $notifiedAt = now()->subMinutes(10)->startOfSecond();
        $spamTicket->forceFill([
            'admin_last_read_at' => null,
            'admin_reply_notified_at' => $notifiedAt,
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $spamTicket))
            ->assertOk()
            ->assertSee('Ticket ini diarsipkan sebagai Spam')
            ->assertSee('Restore Ticket')
            ->assertSee($note->body)
            ->assertDontSee('Kirim Balasan Admin')
            ->assertDontSee('Simpan Triase')
            ->assertDontSee('Arsipkan sebagai Spam')
            ->assertDontSee('Tambah Internal Note');

        $spamTicket->refresh();
        $this->assertNull($spamTicket->admin_last_read_at);
        $this->assertEquals($notifiedAt->timestamp, $spamTicket->admin_reply_notified_at?->timestamp);

        // Direct reply/triage/note mutations rejected on trashed Ticket
        $this->actingAs($admin)
            ->post("/admin/tickets/{$spamTicket->ticket_code}/messages", ['body' => 'Balas spam'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch("/admin/tickets/{$spamTicket->ticket_code}", ['status' => 'in_progress'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post("/admin/tickets/{$spamTicket->ticket_code}/notes", ['body' => 'Note baru'])
            ->assertNotFound();
    }

    public function test_restoring_spam_ticket_returns_it_to_its_exact_prior_status(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();

        $activeSpam = Ticket::factory()->status(TicketStatus::WaitingForCustomer)->create([
            'user_id' => $customer->id,
            'deleted_at' => now(),
        ]);

        $closedSpam = Ticket::factory()->status(TicketStatus::Closed)->create([
            'user_id' => $customer->id,
            'closed_at' => now()->subDay(),
            'deleted_at' => now(),
        ]);

        // Restore active ticket (Waiting for Customer)
        $this->actingAs($admin)
            ->post("/admin/tickets/{$activeSpam->ticket_code}/restore")
            ->assertRedirect("/admin/tickets/{$activeSpam->ticket_code}");

        $activeSpam->refresh();
        $this->assertFalse($activeSpam->trashed());
        $this->assertSame(TicketStatus::WaitingForCustomer, $activeSpam->status);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($activeSpam->ticket_code);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'spam']))
            ->assertOk()
            ->assertDontSee($activeSpam->ticket_code)
            ->assertSee($closedSpam->ticket_code);

        $this->actingAs($customer)
            ->get("/tickets/{$activeSpam->ticket_code}")
            ->assertOk()
            ->assertSee('Waiting for Customer');

        // Restore closed ticket (Closed)
        $this->actingAs($admin)
            ->post("/admin/tickets/{$closedSpam->ticket_code}/restore")
            ->assertRedirect("/admin/tickets/{$closedSpam->ticket_code}");

        $closedSpam->refresh();
        $this->assertFalse($closedSpam->trashed());
        $this->assertSame(TicketStatus::Closed, $closedSpam->status);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'closed']))
            ->assertOk()
            ->assertSee($closedSpam->ticket_code);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'spam']))
            ->assertOk()
            ->assertDontSee($closedSpam->ticket_code);
    }
}
