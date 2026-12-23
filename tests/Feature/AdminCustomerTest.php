<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CustomerModerationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_are_forbidden_from_all_admin_customer_routes(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.customers.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.customers.show', $other))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.customers.suspend', $other))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.customers.unsuspend', $other))
            ->assertForbidden();
    }

    public function test_admin_cannot_view_or_suspend_admin_user_via_customer_routes_or_service(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $otherAdmin))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.customers.suspend', $otherAdmin))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.customers.unsuspend', $otherAdmin))
            ->assertNotFound();

        $service = app(CustomerModerationService::class);

        try {
            $service->suspend($otherAdmin, $admin);
            $this->fail('Expected ValidationException when attempting to suspend an Admin.');
        } catch (ValidationException) {
            $this->assertFalse($otherAdmin->fresh()->is_suspended);
        }

        $this->expectException(AuthorizationException::class);
        $service->suspend($customer, $customer);
    }

    public function test_directory_paginates_shows_quota_counts_without_n_plus_one_and_supports_search(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Pemilik Askan']);
        $category = Category::factory()->create();

        $target = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'active_ticket_quota' => 3,
            'created_at' => now(),
        ]);

        // 2 active (Open + Resolved) should count; Closed + soft-deleted should NOT count
        Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $target->id,
            'category_id' => $category->id,
        ]);
        Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $target->id,
            'category_id' => $category->id,
        ]);
        Ticket::factory()->status(TicketStatus::Closed)->create([
            'user_id' => $target->id,
            'category_id' => $category->id,
            'closed_by_type' => ClosedByType::Customer,
        ]);
        Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $target->id,
            'category_id' => $category->id,
            'deleted_at' => now(),
        ]);

        User::factory()->unverified()->suspended()->create([
            'name' => 'Siti Suspended',
            'email' => 'siti@example.com',
            'created_at' => now()->subMinute(),
        ]);

        User::factory()->count(15)->create([
            'created_at' => now()->subMinutes(5),
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($admin)->get(route('admin.customers.index'));

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertViewHas('customers', fn ($paginator) => $paginator->count() === 15 && $paginator->total() === 17)
            ->assertSee('Budi Santoso')
            ->assertSee('2 / 3')
            ->assertSee('Siti Suspended')
            ->assertSee('Suspended')
            ->assertSee('Belum terverifikasi')
            ->assertDontSee('Pemilik Askan</span>', false);

        // Expect a constant small number of queries (session/auth + count + paginated customers withCount)
        $this->assertLessThanOrEqual(6, $queryCount, "Too many queries ({$queryCount}) on customer directory — possible N+1.");

        // Case-insensitive search
        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['q' => 'BUDI@']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Suspended');
    }

    public function test_customer_detail_shows_complete_ticket_history_including_spam(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Rina Riwayat', 'active_ticket_quota' => 2]);
        $category = Category::factory()->create(['name' => 'Laporan Bug']);

        $activeTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Tiket Aktif Rina',
        ]);
        $spamTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Tiket Spam Rina',
            'deleted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Rina Riwayat')
            ->assertSee('1 / 2')
            ->assertSee($activeTicket->ticket_code)
            ->assertSee('Tiket Aktif Rina')
            ->assertSee($spamTicket->ticket_code)
            ->assertSee('Tiket Spam Rina')
            ->assertSee('Spam')
            ->assertSee(route('admin.tickets.show', $spamTicket), false);
    }

    public function test_suspending_customer_invalidates_db_sessions_blocks_access_leaves_tickets_intact_sends_no_email_and_shows_badge(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'Dedi Nakal',
            'email' => 'dedi@example.com',
            'password' => 'rahasia123',
        ]);
        $otherCustomer = User::factory()->create();
        $category = Category::factory()->create();

        $activeTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Tiket Sebelum Suspend',
        ]);

        // Seed active rows in sessions table
        DB::table('sessions')->insert([
            [
                'id' => 'sess-customer-1',
                'user_id' => $customer->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'TestBrowser',
                'payload' => 'payload1',
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'sess-other-1',
                'user_id' => $otherCustomer->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'TestBrowser',
                'payload' => 'payload2',
                'last_activity' => now()->timestamp,
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.customers.suspend', $customer))
            ->assertRedirect()
            ->assertSessionHas('status');

        $customer->refresh();
        $this->assertTrue($customer->is_suspended);
        $this->assertNotNull($customer->suspended_at);

        // Customer's DB sessions deleted; other user's session intact
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-customer-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'sess-other-1']);

        // No email sent in MVP
        Mail::assertNothingSent();
        Mail::assertNothingQueued();

        // Active ticket remains at its current status
        $this->assertSame(TicketStatus::Open, $activeTicket->fresh()->status);

        // Suspended badge visible on Admin views
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dedi Nakal')
            ->assertSee('Suspended');

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $activeTicket))
            ->assertOk()
            ->assertSee('Suspended');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Suspended');

        // Active authenticated session blocked on next request
        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Creating tickets and posting messages blocked while suspended
        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Coba buat',
                'body' => 'Tidak boleh lolos',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $activeTicket), [
                'body' => 'Coba balas',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        // Login blocked with clear Bahasa Indonesia suspension message
        $this->from('/login')
            ->post('/login', [
                'email' => 'dedi@example.com',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Akun Anda sedang ditangguhkan. Silakan hubungi Admin untuk informasi lebih lanjut.',
            ]);
        $this->assertGuest();
    }

    public function test_seven_day_auto_close_still_closes_resolved_ticket_of_suspended_customer(): void
    {
        $customer = User::factory()->suspended()->create();
        $resolvedAt = now()->subHours(169);

        $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'resolved_at' => $resolvedAt,
        ]);

        $this->artisan('askan:auto-close-resolved')->assertSuccessful();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertSame(ClosedByType::System, $ticket->closed_by_type);
        $this->assertNotNull($ticket->closed_at);
    }

    public function test_unsuspending_customer_restores_login_and_ticket_access(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->suspended()->create([
            'email' => 'pulih@example.com',
            'password' => 'rahasia123',
        ]);
        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.customers.unsuspend', $customer))
            ->assertRedirect()
            ->assertSessionHas('status');

        $customer->refresh();
        $this->assertFalse($customer->is_suspended);
        $this->assertNull($customer->suspended_at);

        // Reset session auth to login fresh as Customer
        $this->post(route('logout'));

        $this->post('/login', [
            'email' => 'pulih@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('tickets.index'));

        $this->assertAuthenticatedAs($customer);

        $this->post(route('tickets.store'), [
            'category_id' => $category->id,
            'subject' => 'Tiket Setelah Pulih',
            'body' => 'Kini saya sudah bisa membuat Ticket lagi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'user_id' => $customer->id,
            'subject' => 'Tiket Setelah Pulih',
        ]);
    }
}
