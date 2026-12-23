<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\InternalPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTicketTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);
    }

    public function test_customers_are_forbidden_from_all_admin_ticket_routes(): void
    {
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get("/admin/tickets/{$ticket->ticket_code}")
            ->assertForbidden();

        $this->actingAs($customer)
            ->post("/admin/tickets/{$ticket->ticket_code}/messages", ['body' => 'Coba nyusup'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch("/admin/tickets/{$ticket->ticket_code}", ['internal_priority' => 'high'])
            ->assertForbidden();
    }

    public function test_admin_dashboard_displays_accurate_summary_metrics_excluding_soft_deleted_tickets(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        // Open + customer last => counts in Open & Needs Response
        Ticket::factory()->count(2)->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Customer,
        ]);
        // Open + null last_message_by_role => counts in Open & Needs Response (FR-ADM-01)
        Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'last_message_by_role' => null,
        ]);
        // Open + admin last => counts in Open only
        Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Admin,
        ]);

        // In Progress + customer last => counts in In Progress & Needs Response
        Ticket::factory()->status(TicketStatus::InProgress)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Customer,
        ]);
        // In Progress + admin last => counts in In Progress only
        Ticket::factory()->count(2)->status(TicketStatus::InProgress)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Admin,
        ]);

        // Waiting for Customer + customer last => counts in Waiting for Customer only (NOT Needs Response)
        Ticket::factory()->status(TicketStatus::WaitingForCustomer)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Customer,
        ]);

        // Resolved + Closed => excluded from Open/In Progress/Waiting/Needs Response
        Ticket::factory()->status(TicketStatus::Resolved)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Customer,
        ]);
        Ticket::factory()->status(TicketStatus::Closed)->create([
            'category_id' => $category->id,
            'closed_by_type' => ClosedByType::Customer,
            'last_message_by_role' => UserRole::Customer,
        ]);

        // Soft-deleted Open + customer last => excluded from ALL metrics
        Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'last_message_by_role' => UserRole::Customer,
            'deleted_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'open' => 4,
                'in_progress' => 3,
                'waiting_for_customer' => 1,
                'needs_response' => 4,
            ])
            ->assertSee('Open')
            ->assertSee('In Progress')
            ->assertSee('Waiting for Customer')
            ->assertSee('Needs Response')
            ->assertSee('Semua Internal Priority');
    }

    public function test_default_queue_orders_active_tickets_by_priority_then_fifo_and_separates_closed_tab(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        $lowNew = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'subject' => 'LOW_NEW',
            'internal_priority' => InternalPriority::Low,
            'last_message_at' => now()->subMinutes(10),
        ]);
        $normalOld = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'category_id' => $category->id,
            'subject' => 'NORMAL_OLD',
            'internal_priority' => InternalPriority::Normal,
            'last_message_at' => now()->subHours(5),
        ]);
        $highNew = Ticket::factory()->status(TicketStatus::WaitingForCustomer)->create([
            'category_id' => $category->id,
            'subject' => 'HIGH_NEW',
            'internal_priority' => InternalPriority::High,
            'last_message_at' => now()->subMinutes(30),
        ]);
        $lowOld = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'category_id' => $category->id,
            'subject' => 'LOW_OLD',
            'internal_priority' => InternalPriority::Low,
            'last_message_at' => now()->subHours(3),
        ]);
        $highOld = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'subject' => 'HIGH_OLD',
            'internal_priority' => InternalPriority::High,
            'last_message_at' => now()->subHours(4),
        ]);
        $normalNew = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'subject' => 'NORMAL_NEW',
            'internal_priority' => InternalPriority::Normal,
            'last_message_at' => now()->subMinutes(20),
        ]);

        $closed = Ticket::factory()->status(TicketStatus::Closed)->create([
            'category_id' => $category->id,
            'subject' => 'CLOSED_CASE',
            'closed_by_type' => ClosedByType::Customer,
            'closed_at' => now()->subHour(),
        ]);

        $spam = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $category->id,
            'subject' => 'SPAM_CASE',
            'internal_priority' => InternalPriority::High,
            'deleted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                $highOld->ticket_code,
                $highNew->ticket_code,
                $normalOld->ticket_code,
                $normalNew->ticket_code,
                $lowOld->ticket_code,
                $lowNew->ticket_code,
            ])
            ->assertDontSee($closed->ticket_code)
            ->assertDontSee($spam->ticket_code);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tab' => 'closed']))
            ->assertOk()
            ->assertSee($closed->ticket_code)
            ->assertDontSee($highOld->ticket_code)
            ->assertDontSee($spam->ticket_code);
    }

    public function test_admin_queue_paginates_at_15_per_page_without_n_plus_one_queries(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        // Create 18 distinct customers so lazy-loading user/category would trigger 30+ extra queries.
        for ($i = 1; $i <= 18; $i++) {
            $customer = User::factory()->create(['name' => "Customer {$i}"]);
            Ticket::factory()->status(TicketStatus::Open)->create([
                'user_id' => $customer->id,
                'category_id' => $category->id,
                'last_message_at' => now()->subMinutes(100 - $i),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertCount(15, $response->viewData('tickets'));
        $this->assertSame(18, $response->viewData('tickets')->total());
        // Metrics (4) + count (1) + tickets (1) + eager users (1) + eager categories (1) + categories dropdown (1) + auth/session (<=2).
        $this->assertLessThanOrEqual(12, count($queries), 'Terdeteksi kemungkinan N+1 query pada antrean Admin.');

        $page2 = $this->actingAs($admin)->get(route('admin.dashboard', ['page' => 2]));
        $page2->assertOk();
        $this->assertCount(3, $page2->viewData('tickets'));
    }

    public function test_admin_can_filter_queue_by_status_category_and_internal_priority(): void
    {
        $admin = $this->createAdmin();
        $bugCategory = Category::factory()->create(['name' => 'Laporan Bug']);
        $featureCategory = Category::factory()->create(['name' => 'Permintaan Fitur']);

        $matching = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'category_id' => $bugCategory->id,
            'internal_priority' => InternalPriority::High,
            'subject' => 'Bug kritikal pembayaran',
        ]);
        $wrongStatus = Ticket::factory()->status(TicketStatus::Open)->create([
            'category_id' => $bugCategory->id,
            'internal_priority' => InternalPriority::High,
            'subject' => 'Bug lain masih open',
        ]);
        $wrongCategory = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'category_id' => $featureCategory->id,
            'internal_priority' => InternalPriority::High,
            'subject' => 'Fitur prioritas tinggi',
        ]);
        $wrongPriority = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'category_id' => $bugCategory->id,
            'internal_priority' => InternalPriority::Low,
            'subject' => 'Bug prioritas rendah',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'status' => TicketStatus::InProgress->value,
                'category_id' => $bugCategory->id,
                'internal_priority' => InternalPriority::High->value,
            ]))
            ->assertOk()
            ->assertSee($matching->ticket_code)
            ->assertDontSee($wrongStatus->ticket_code)
            ->assertDontSee($wrongCategory->ticket_code)
            ->assertDontSee($wrongPriority->ticket_code);
    }

    public function test_admin_can_search_queue_case_insensitively_by_code_subject_name_or_email(): void
    {
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        $budi = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'Budi.Santoso@Example.com',
        ]);
        $siti = User::factory()->create([
            'name' => 'Siti Rahma',
            'email' => 'siti@domain.test',
        ]);

        $budiTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $budi->id,
            'category_id' => $category->id,
            'subject' => 'Gagal Export Laporan PDF',
        ]);
        $sitiTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $siti->id,
            'category_id' => $category->id,
            'subject' => 'Pertanyaan Jadwal Maintenance',
        ]);

        // Search by ticket_code (lowercase)
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['q' => strtolower($budiTicket->ticket_code)]))
            ->assertOk()
            ->assertSee($budiTicket->ticket_code)
            ->assertDontSee($sitiTicket->ticket_code);

        // Search by subject (mixed case)
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['q' => 'export laporan']))
            ->assertOk()
            ->assertSee($budiTicket->ticket_code)
            ->assertDontSee($sitiTicket->ticket_code);

        // Search by customer name (uppercase)
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['q' => 'BUDI SANTOSO']))
            ->assertOk()
            ->assertSee($budiTicket->ticket_code)
            ->assertDontSee($sitiTicket->ticket_code);

        // Search by customer email (lowercase)
        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['q' => 'budi.santoso@example.com']))
            ->assertOk()
            ->assertSee($budiTicket->ticket_code)
            ->assertDontSee($sitiTicket->ticket_code);
    }

    public function test_admin_can_view_ticket_detail_and_post_one_click_reply_with_default_and_override_status(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['name' => 'Rina Wijaya', 'email' => 'rina@example.com']);
        $category = Category::factory()->create(['name' => 'Laporan Bug']);

        $openTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'internal_priority' => InternalPriority::High,
            'last_message_by_role' => UserRole::Customer,
            'admin_last_read_at' => null,
        ]);
        $openTicket->messages()->create([
            'user_id' => $customer->id,
            'sender_role' => UserRole::Customer,
            'body' => 'Tombol simpan tidak merespons.',
        ]);

        // Detail page defaults target_status to in_progress when Ticket is Open.
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $openTicket))
            ->assertOk()
            ->assertSee($openTicket->ticket_code)
            ->assertSee('Rina Wijaya')
            ->assertSee('rina@example.com')
            ->assertSee('High')
            ->assertSee('Tombol simpan tidak merespons.')
            ->assertSee('value="in_progress" selected', false);

        // Reply without explicit target_status: Open -> In Progress.
        $this->travelTo(now()->addMinutes(5));
        $firstReplyAt = now()->copy();

        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Sedang **saya cek** <script>alert(1)</script>.',
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket))
            ->assertSessionHas('status');

        $openTicket->refresh();
        $this->assertSame(TicketStatus::InProgress, $openTicket->status);
        $this->assertSame(UserRole::Admin, $openTicket->last_message_by_role);
        $this->assertEquals($firstReplyAt->timestamp, $openTicket->last_message_at?->timestamp);
        $this->assertEquals($firstReplyAt->timestamp, $openTicket->admin_last_read_at?->timestamp);

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $openTicket))
            ->assertOk()
            ->assertSee('<strong>saya cek</strong>', false)
            ->assertDontSee('<script>', false);

        // Reply with explicit target_status=waiting_for_customer keeps status when omitted on next reply.
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Mohon kirim tangkapan layar konsol browser.',
                'target_status' => TicketStatus::WaitingForCustomer->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket));

        $this->assertSame(TicketStatus::WaitingForCustomer, $openTicket->refresh()->status);

        // Reply omitting target_status preserves current active status (Waiting for Customer).
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Tambahan panduan mengambil log konsol.',
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket));

        $this->assertSame(TicketStatus::WaitingForCustomer, $openTicket->refresh()->status);

        // Reply with target_status=resolved sets resolved_at.
        $this->travelTo(now()->addMinutes(5));
        $resolvedAt = now()->copy();

        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Perbaikan sudah diterapkan, silakan dicoba kembali.',
                'target_status' => TicketStatus::Resolved->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket));

        $openTicket->refresh();
        $this->assertSame(TicketStatus::Resolved, $openTicket->status);
        $this->assertEquals($resolvedAt->timestamp, $openTicket->resolved_at?->timestamp);

        // Moving away from Resolved via reply clears resolved_at.
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Saya temukan edge case lain, saya lanjut investigasi.',
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket));

        $openTicket->refresh();
        $this->assertSame(TicketStatus::InProgress, $openTicket->status);
        $this->assertNull($openTicket->resolved_at);

        // Reply with target_status=closed force-closes with closed_by_type=admin.
        $this->travelTo(now()->addMinutes(5));
        $closedAt = now()->copy();

        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $openTicket), [
                'body' => 'Duplikat dengan laporan sebelumnya, Ticket ini saya tutup.',
                'target_status' => TicketStatus::Closed->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket));

        $openTicket->refresh();
        $this->assertSame(TicketStatus::Closed, $openTicket->status);
        $this->assertSame(ClosedByType::Admin, $openTicket->closed_by_type);
        $this->assertEquals($closedAt->timestamp, $openTicket->closed_at?->timestamp);

        // Empty body rejected with Bahasa Indonesia validation error.
        $activeTicket = Ticket::factory()->create(['category_id' => $category->id]);
        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $activeTicket))
            ->post(route('admin.tickets.messages.store', $activeTicket), ['body' => '   '])
            ->assertRedirect(route('admin.tickets.show', $activeTicket))
            ->assertSessionHasErrors(['body' => 'Isi balasan Message wajib diisi.']);

        // Append-only: no edit/delete routes for TicketMessage even for Admin.
        $message = $openTicket->messages()->firstOrFail();
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$openTicket->ticket_code}/messages/{$message->id}", ['body' => 'Diedit'])
            ->assertNotFound();
        $this->actingAs($admin)
            ->delete("/admin/tickets/{$openTicket->ticket_code}/messages/{$message->id}")
            ->assertNotFound();
    }

    public function test_admin_can_triage_active_ticket_and_closed_ticket_rejects_replies_and_status_changes(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $generalCategory = Category::factory()->create(['name' => 'Pertanyaan Umum']);
        $bugCategory = Category::factory()->create(['name' => 'Laporan Bug']);
        $inactiveCategory = Category::factory()->create(['name' => 'Arsip Lama', 'is_active' => false]);

        $ticket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $generalCategory->id,
            'internal_priority' => InternalPriority::Low,
        ]);

        // Move Open -> Resolved, update internal_priority -> High, reassign category -> bugCategory.
        $this->travelTo(now()->addMinutes(10));
        $resolvedAt = now()->copy();

        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::Resolved->value,
                'internal_priority' => InternalPriority::High->value,
                'category_id' => $bugCategory->id,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHas('status');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertEquals($resolvedAt->timestamp, $ticket->resolved_at?->timestamp);
        $this->assertSame(InternalPriority::High, $ticket->internal_priority);
        $this->assertSame($bugCategory->id, $ticket->category_id);

        // Customer still never sees internal_priority or premature Service Tier anywhere.
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('internal_priority', false)
            ->assertDontSee('Priority: High', false)
            ->assertDontSee('Service Tier', false);

        // Reject reassigning to an inactive category.
        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->patch(route('admin.tickets.update', $ticket), [
                'category_id' => $inactiveCategory->id,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHasErrors('category_id');

        // Move freely from Resolved -> Waiting for Customer (clears resolved_at).
        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::WaitingForCustomer->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(TicketStatus::WaitingForCustomer, $ticket->status);
        $this->assertNull($ticket->resolved_at);

        // Move Waiting for Customer -> Open.
        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::Open->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame(TicketStatus::Open, $ticket->refresh()->status);

        // Force-close directly to Closed (closed_by_type = admin).
        $this->travelTo(now()->addMinutes(10));
        $closedAt = now()->copy();

        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::Closed->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertSame(ClosedByType::Admin, $ticket->closed_by_type);
        $this->assertEquals($closedAt->timestamp, $ticket->closed_at?->timestamp);

        // Closed view is read-only and shows who closed it and canonical glossary label.
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Internal Priority: High', false)
            ->assertSee('Ditutup oleh Admin', false)
            ->assertSee('WIB', false)
            ->assertDontSee('id="body"', false)
            ->assertDontSee('Kirim Balasan Admin', false)
            ->assertDontSee('Simpan Triase', false);

        // Closed Ticket rejects Admin replies and ALL triage mutations (status, internal_priority, category_id).
        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Coba balas di Ticket Closed.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::Open->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->patch(route('admin.tickets.update', $ticket), [
                'internal_priority' => InternalPriority::Low->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->patch(route('admin.tickets.update', $ticket), [
                'category_id' => $generalCategory->id,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHasErrors('status');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertSame(InternalPriority::High, $ticket->internal_priority);
        $this->assertSame($bugCategory->id, $ticket->category_id);
        $this->assertDatabaseCount('ticket_messages', 0);
    }
}
