<?php

namespace Tests\Feature;

use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_customer_can_create_ticket_with_opening_message_and_reference_code(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Laporan Bug', 'slug' => 'laporan-bug']);

        $response = $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Tombol simpan tidak merespons',
                'body' => "Halo Admin,\n\nSaat klik **Simpan**, tidak terjadi apa-apa.",
                'internal_priority' => 'high',
                'service_tier' => 'priority',
                'status' => 'closed',
            ]);

        $ticket = Ticket::query()->sole();

        $this->assertSame('ASK-0001', $ticket->ticket_code);
        $this->assertSame($customer->id, $ticket->user_id);
        $this->assertSame($category->id, $ticket->category_id);
        $this->assertSame('Tombol simpan tidak merespons', $ticket->subject);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(InternalPriority::Normal, $ticket->internal_priority);
        $this->assertSame(ServiceTier::Standard, $ticket->service_tier);
        $this->assertSame(UserRole::Customer, $ticket->last_message_by_role);
        $this->assertNotNull($ticket->last_message_at);
        $this->assertNull($ticket->admin_last_read_at);
        $this->assertNotNull($ticket->customer_last_read_at);

        $this->assertCount(1, $ticket->messages);
        $openingMessage = $ticket->messages->first();
        $this->assertSame($customer->id, $openingMessage->user_id);
        $this->assertSame(UserRole::Customer, $openingMessage->sender_role);
        $this->assertSame("Halo Admin,\n\nSaat klik **Simpan**, tidak terjadi apa-apa.", $openingMessage->body);

        $response->assertRedirect(route('tickets.show', $ticket));
    }

    public function test_ticket_code_expands_beyond_four_digits_after_ask_9999(): void
    {
        $this->assertSame('ASK-0001', Ticket::formatCode(1));
        $this->assertSame('ASK-9999', Ticket::formatCode(9999));
        $this->assertSame('ASK-10000', Ticket::formatCode(10000));
    }

    public function test_customer_portal_lists_only_own_non_spam_tickets_paginated_with_wib_and_quota(): void
    {
        $customer = User::factory()->create(['active_ticket_quota' => 2]);
        $otherCustomer = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Pertanyaan Umum']);

        $otherTicket = Ticket::factory()->create([
            'user_id' => $otherCustomer->id,
            'category_id' => $category->id,
            'subject' => 'Ticket Rahasia Orang Lain',
        ]);

        $spamTicket = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Ticket Spam Terhapus',
        ]);
        $spamTicket->delete();

        // 1 active ticket (Resolved counts) + 11 closed tickets = 12 visible tickets (10 per page)
        Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Ticket Resolved Terbaru',
            'updated_at' => now(),
        ]);

        foreach (range(1, 11) as $i) {
            Ticket::factory()->status(TicketStatus::Closed)->create([
                'user_id' => $customer->id,
                'category_id' => $category->id,
                'subject' => "Ticket Closed {$i}",
                'updated_at' => now()->subMinutes($i * 10),
            ]);
        }

        $page1 = $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('1 / 2', false)
            ->assertSee('Ticket Resolved Terbaru', false)
            ->assertSee('Resolved', false)
            ->assertSee('WIB', false)
            ->assertDontSee($otherTicket->subject, false)
            ->assertDontSee('Ticket Spam Terhapus', false)
            ->assertDontSee('Ticket Closed 10', false)
            ->assertDontSee('internal_priority', false);

        $page1->assertSee('Ticket Closed 9', false);

        $this->actingAs($customer)
            ->get(route('tickets.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Ticket Closed 10', false)
            ->assertSee('Ticket Closed 11', false)
            ->assertDontSee('Ticket Resolved Terbaru', false);
    }

    public function test_active_ticket_quota_counts_all_four_active_statuses_and_excludes_closed_and_spam(): void
    {
        $category = Category::factory()->create();

        foreach ([
            TicketStatus::Open,
            TicketStatus::InProgress,
            TicketStatus::WaitingForCustomer,
            TicketStatus::Resolved,
        ] as $activeStatus) {
            $customer = User::factory()->create(['active_ticket_quota' => 1]);
            Ticket::factory()->status($activeStatus)->create([
                'user_id' => $customer->id,
                'category_id' => $category->id,
            ]);

            $this->actingAs($customer)
                ->get(route('tickets.create'))
                ->assertOk()
                ->assertSee('Kuota Active Ticket Anda sudah penuh (1 / 1)', false)
                ->assertDontSee('name="subject"', false);

            $this->actingAs($customer)
                ->from(route('tickets.create'))
                ->post(route('tickets.store'), [
                    'category_id' => $category->id,
                    'subject' => 'Percobaan melebihi kuota',
                    'body' => 'Isi pesan',
                ])
                ->assertRedirect(route('tickets.create'))
                ->assertSessionHasErrors('quota');

            $this->assertSame(1, Ticket::withTrashed()->where('user_id', $customer->id)->count());
        }

        // Closed ticket and soft-deleted spam ticket both free the quota.
        $freedCustomer = User::factory()->create(['active_ticket_quota' => 1]);
        Ticket::factory()->status(TicketStatus::Closed)->create([
            'user_id' => $freedCustomer->id,
            'category_id' => $category->id,
        ]);
        $spam = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $freedCustomer->id,
            'category_id' => $category->id,
        ]);
        $spam->delete();

        $this->actingAs($freedCustomer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Ticket Baru Setelah Kuota Bebas',
                'body' => 'Sudah bisa kirim lagi.',
            ])
            ->assertRedirect();

        $this->assertSame(3, Ticket::withTrashed()->where('user_id', $freedCustomer->id)->count());
    }

    public function test_unverified_customer_is_locked_from_creating_ticket_in_ui_and_server(): void
    {
        $customer = User::factory()->unverified()->create();
        $category = Category::factory()->create();

        $this->actingAs($customer)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Email Anda belum diverifikasi', false)
            ->assertDontSee('name="subject"', false);

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Belum verifikasi',
                'body' => 'Harusnya ditolak',
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_creation_page_shows_unavailable_message_when_no_active_category_exists(): void
    {
        $customer = User::factory()->create();
        $inactive = Category::factory()->inactive()->create(['name' => 'Nonaktif']);

        $this->actingAs($customer)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Pengajuan Ticket sementara tidak tersedia', false)
            ->assertDontSee('name="category_id"', false);

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $inactive->id,
                'subject' => 'Kategori nonaktif',
                'body' => 'Harusnya ditolak',
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_ticket_detail_renders_chronological_sanitized_markdown_and_hides_internal_priority(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $category = Category::factory()->create(['name' => 'Laporan Bug']);

        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'subject' => 'Masalah Tampilan',
            'internal_priority' => InternalPriority::High,
        ]);

        $ticket->messages()->create([
            'user_id' => $customer->id,
            'sender_role' => UserRole::Customer,
            'body' => "**Langkah** <script>alert('xss')</script> <img src=x onerror=\"alert(1)\"> [klik](javascript:alert(1)) [aman](https://example.com)",
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(5),
        ]);

        $ticket->messages()->create([
            'user_id' => $admin->id,
            'sender_role' => UserRole::Admin,
            'body' => 'Balasan resmi dari _Admin_.',
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSeeInOrder(['Budi Santoso', 'Customer', 'Admin Utama', 'Admin'])
            ->assertSee('<strong>Langkah</strong>', false)
            ->assertSee('<em>Admin</em>', false)
            ->assertSee('href="https://example.com"', false)
            ->assertSee('WIB', false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('onerror=', false)
            ->assertDontSee('javascript:', false)
            ->assertDontSee('internal_priority', false)
            ->assertDontSee('Internal Priority', false)
            ->assertDontSee('>High<', false);

        $this->assertArrayNotHasKey('internal_priority', $ticket->toArray());
        $this->assertStringNotContainsString('alert(1)', $response->getContent());
    }

    public function test_anti_idor_denies_other_customer_and_soft_deleted_ticket_access(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($stranger)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();

        $ticket->delete();

        $this->actingAs($owner)
            ->get('/tickets/'.$ticket->ticket_code)
            ->assertNotFound();
    }

    public function test_validation_errors_on_ticket_creation_are_in_bahasa_indonesia(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors([
                'category_id' => 'Kategori wajib dipilih.',
                'subject' => 'Subjek Ticket wajib diisi.',
                'body' => 'Deskripsi awal wajib diisi.',
            ]);
    }
}
