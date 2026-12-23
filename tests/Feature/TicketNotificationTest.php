<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use App\Mail\AdminCustomerRepliedMail;
use App\Mail\AdminTicketCreatedMail;
use App\Mail\CustomerAdminRepliedMail;
use App\Mail\CustomerTicketStatusChangedMail;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_badges_track_independently_and_clear_on_open(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $baseTime = now()->startOfSecond();
        $this->travelTo($baseTime);

        // Customer creates ticket -> unread for Admin, read for Customer
        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Kendala login SSO',
                'body' => 'Detail rahasia pembuka yang tidak boleh bocor ke email.',
            ])
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertTrue($ticket->isUnreadForAdmin());
        $this->assertFalse($ticket->isUnreadForCustomer());
        $this->assertNull($ticket->admin_last_read_at);
        $this->assertNotNull($ticket->customer_last_read_at);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum Dibaca');

        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertDontSee('Belum Dibaca');

        // Admin opens detail page -> clears unread and resets admin_reply_notified_at, without bumping updated_at
        $originalUpdatedAt = $ticket->updated_at->copy();
        $ticket->forceFill(['admin_reply_notified_at' => $baseTime])->save();

        $this->travel(2)->minutes();
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Tandai Belum Dibaca');

        $ticket->refresh();
        $this->assertFalse($ticket->isUnreadForAdmin());
        $this->assertNotNull($ticket->admin_last_read_at);
        $this->assertNull($ticket->admin_reply_notified_at);
        $this->assertEquals($originalUpdatedAt->timestamp, $ticket->updated_at->timestamp);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Belum Dibaca');

        // Admin replies -> unread for Customer, read for Admin
        $this->travel(1)->minute();
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Balasan rahasia admin.',
                'target_status' => TicketStatus::WaitingForCustomer->value,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertTrue($ticket->isUnreadForCustomer());
        $this->assertFalse($ticket->isUnreadForAdmin());

        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Belum Dibaca');

        // Customer opens detail page -> clears unread and resets customer_reply_notified_at
        $ticket->forceFill(['customer_reply_notified_at' => now()])->save();

        $this->travel(1)->minute();
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Tandai Belum Dibaca');

        $ticket->refresh();
        $this->assertFalse($ticket->isUnreadForCustomer());
        $this->assertNull($ticket->customer_reply_notified_at);

        $this->actingAs($customer)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertDontSee('Belum Dibaca');

        // Customer replies -> unread for Admin again
        $this->travel(1)->minute();
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => 'Terima kasih, ini informasi tambahan.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertTrue($ticket->isUnreadForAdmin());
        $this->assertFalse($ticket->isUnreadForCustomer());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum Dibaca');
    }

    public function test_creating_ticket_queues_brief_email_to_admin_without_message_body(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create(['email' => 'owner@askan.test']);
        $customer = User::factory()->create(['name' => 'Budi Santoso']);
        $category = Category::factory()->create(['name' => 'Laporan Bug']);
        $secretBody = 'Rahasia pembuka tiket tidak boleh ada di email.';

        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Tombol bayar tidak merespons',
                'body' => $secretBody,
            ])
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();

        Mail::assertNothingSent();
        Mail::assertQueued(AdminTicketCreatedMail::class, 1);
        Mail::assertQueued(AdminTicketCreatedMail::class, function (AdminTicketCreatedMail $mail) use ($admin, $ticket, $category, $customer, $secretBody): bool {
            $this->assertSame(3, $mail->tries);
            $this->assertSame([60, 300, 900], $mail->backoff);

            $mail->assertTo($admin->email);
            $mail->assertSeeInHtml($ticket->ticket_code);
            $mail->assertSeeInHtml($category->name);
            $mail->assertSeeInHtml($ticket->subject);
            $mail->assertSeeInHtml($customer->name);
            $mail->assertSeeInHtml(route('admin.tickets.show', $ticket));
            $mail->assertDontSeeInHtml($secretBody);

            return true;
        });
    }

    public function test_creating_ticket_uses_config_admin_email_fallback_and_dispatches_to_queue(): void
    {
        Queue::fake();
        config()->set('askan.admin.email', 'fallback-admin@askan.test');

        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Pertanyaan integrasi',
                'body' => 'Bagaimana cara menghubungkan webhook?',
            ])
            ->assertRedirect();

        Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job): bool {
            return $job->mailable instanceof AdminTicketCreatedMail
                && $job->mailable->hasTo('fallback-admin@askan.test');
        });
    }

    public function test_customer_reply_queues_brief_email_with_5_minute_cooldown_and_reset_on_open(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create(['email' => 'owner@askan.test']);
        $customer = User::factory()->create(['name' => 'Siti Aminah']);
        $category = Category::factory()->create();
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'admin_reply_notified_at' => null,
        ]);

        $baseTime = now()->startOfSecond();
        $this->travelTo($baseTime);

        // 1st reply -> queued
        $secret1 = 'Pesan rahasia pelanggan nomor satu.';
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), ['body' => $secret1])
            ->assertRedirect();

        Mail::assertNothingSent();
        Mail::assertQueued(AdminCustomerRepliedMail::class, 1);
        Mail::assertQueued(AdminCustomerRepliedMail::class, function (AdminCustomerRepliedMail $mail) use ($admin, $ticket, $customer, $secret1): bool {
            $this->assertSame(3, $mail->tries);
            $this->assertSame([60, 300, 900], $mail->backoff);
            $mail->assertTo($admin->email);
            $mail->assertSeeInHtml($ticket->ticket_code);
            $mail->assertSeeInHtml($ticket->subject);
            $mail->assertSeeInHtml($customer->name);
            $mail->assertSeeInHtml(route('admin.tickets.show', $ticket));
            $mail->assertDontSeeInHtml($secret1);

            return true;
        });

        // 2nd reply at 4m59s -> suppressed
        $this->travel(299)->seconds();
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), ['body' => 'Pesan kedua masih dalam cooldown.'])
            ->assertRedirect();

        Mail::assertQueued(AdminCustomerRepliedMail::class, 1);

        // 3rd reply at exactly 5m00s -> cooldown expired, queued
        $this->travel(1)->second();
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), ['body' => 'Pesan ketiga setelah 5 menit.'])
            ->assertRedirect();

        Mail::assertQueued(AdminCustomerRepliedMail::class, 2);

        // Admin opens ticket at +1m -> resets cooldown immediately
        $this->travel(1)->minute();
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk();

        // 4th reply at +1m30s -> queued because Admin opened ticket
        $this->travel(30)->seconds();
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), ['body' => 'Pesan keempat setelah admin membuka ticket.'])
            ->assertRedirect();

        Mail::assertQueued(AdminCustomerRepliedMail::class, 3);
    }

    public function test_admin_reply_queues_brief_email_with_5_minute_cooldown_and_reset_on_open(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['email' => 'budi@askan.test']);
        $category = Category::factory()->create();
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'customer_reply_notified_at' => null,
        ]);

        $baseTime = now()->startOfSecond();
        $this->travelTo($baseTime);

        $secretReply = 'Balasan rahasia admin yang tidak boleh bocor.';
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => $secretReply,
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect();

        Mail::assertNothingSent();
        Mail::assertQueued(CustomerAdminRepliedMail::class, 1);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 0);
        Mail::assertQueued(CustomerAdminRepliedMail::class, function (CustomerAdminRepliedMail $mail) use ($customer, $ticket, $secretReply): bool {
            $this->assertSame(3, $mail->tries);
            $this->assertSame([60, 300, 900], $mail->backoff);
            $mail->assertTo($customer->email);
            $mail->assertSeeInHtml($ticket->ticket_code);
            $mail->assertSeeInHtml($ticket->subject);
            $mail->assertSeeInHtml(route('tickets.show', $ticket));
            $mail->assertDontSeeInHtml($secretReply);

            return true;
        });

        // 2nd admin reply at 4m59s -> suppressed
        $this->travel(299)->seconds();
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Balasan kedua dalam cooldown.',
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerAdminRepliedMail::class, 1);

        // 3rd admin reply at 5m00s -> queued
        $this->travel(1)->second();
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Balasan ketiga setelah 5 menit.',
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerAdminRepliedMail::class, 2);

        // Customer opens ticket at +1m -> resets cooldown
        $this->travel(1)->minute();
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk();

        // 4th admin reply at +1m30s -> queued immediately
        $this->travel(30)->seconds();
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Balasan keempat setelah customer membuka ticket.',
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerAdminRepliedMail::class, 3);
    }

    public function test_status_changed_email_is_never_suppressed_and_covers_all_closure_types(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['email' => 'customer@askan.test', 'active_ticket_quota' => 5]);
        $category = Category::factory()->create();

        $baseTime = now()->startOfSecond();
        $this->travelTo($baseTime);

        $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'customer_reply_notified_at' => $baseTime, // Reply cooldown is ACTIVE right now!
        ]);

        // Admin replies and transitions to Resolved within active reply cooldown
        $this->travel(1)->minute();
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Perbaikan sudah kami rilis.',
                'target_status' => TicketStatus::Resolved->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerAdminRepliedMail::class, 0);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 1);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, function (CustomerTicketStatusChangedMail $mail) use ($customer, $ticket): bool {
            $this->assertSame(3, $mail->tries);
            $this->assertSame([60, 300, 900], $mail->backoff);
            $mail->assertTo($customer->email);
            $mail->assertSeeInHtml($ticket->ticket_code);
            $mail->assertSeeInHtml('Resolved');
            $mail->assertSeeInHtml('Konfirmasi Selesai');
            $mail->assertSeeInHtml('7 hari');
            $mail->assertSeeInHtml(route('tickets.show', $ticket));
            $mail->assertDontSeeInHtml('Perbaikan sudah kami rilis.');

            return true;
        });

        // Customer manually closes ticket
        $this->actingAs($customer)
            ->post(route('tickets.close', $ticket))
            ->assertRedirect();

        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 2);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, function (CustomerTicketStatusChangedMail $mail) use ($customer): bool {
            return $mail->hasTo($customer->email)
                && $mail->status === TicketStatus::Closed
                && $mail->closedByType === ClosedByType::Customer;
        });

        // Admin force-closes a second ticket
        $forceClosed = Ticket::factory()->status(TicketStatus::Open)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $forceClosed), [
                'status' => TicketStatus::Closed->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 3);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, function (CustomerTicketStatusChangedMail $mail) use ($customer, $forceClosed): bool {
            if ($mail->ticketCode !== $forceClosed->ticket_code) {
                return false;
            }

            $mail->assertTo($customer->email);
            $mail->assertSeeInHtml('Closed');
            $mail->assertSeeInHtml('ditutup oleh Admin');

            return $mail->closedByType === ClosedByType::Admin;
        });

        // Admin updates priority only -> NO status change email
        $priorityTicket = Ticket::factory()->status(TicketStatus::InProgress)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $priorityTicket), [
                'internal_priority' => 'high',
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 3);

        // System 7-day auto-close via Artisan CLI
        $due = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => now()->subHours(168),
        ]);
        $notDue = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => now()->subHours(167),
        ]);
        $spam = Ticket::factory()->status(TicketStatus::Resolved)->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'resolved_at' => now()->subHours(200),
        ]);
        $spam->delete();

        $this->artisan('askan:auto-close-resolved')
            ->expectsOutputToContain('1 Ticket Resolved berhasil ditutup otomatis.')
            ->assertExitCode(0);

        Mail::assertQueued(CustomerTicketStatusChangedMail::class, 4);
        Mail::assertQueued(CustomerTicketStatusChangedMail::class, function (CustomerTicketStatusChangedMail $mail) use ($customer, $due): bool {
            if ($mail->ticketCode !== $due->ticket_code) {
                return false;
            }

            $mail->assertTo($customer->email);
            $mail->assertSeeInHtml('Closed');
            $mail->assertSeeInHtml('ditutup otomatis oleh sistem');

            return $mail->closedByType === ClosedByType::System;
        });

        Mail::assertNotQueued(CustomerTicketStatusChangedMail::class, fn (CustomerTicketStatusChangedMail $mail) => $mail->ticketCode === $notDue->ticket_code || $mail->ticketCode === $spam->ticket_code);
    }
}
