<?php

namespace Tests\Feature;

use App\Enums\ClosedByType;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class StructuredLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_success_and_failure_are_logged_without_password(): void
    {
        Log::spy();

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin@example.test',
            'password' => 'SuperSecretPassword!99',
        ]);

        // Failed login attempt against Admin email
        $this->post(route('login'), [
            'email' => 'ADMIN@example.test',
            'password' => 'WrongPassword!123',
        ])->assertRedirect();

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $event, array $context): bool {
                $encoded = json_encode($context) ?: '';

                return $event === 'admin.login.failed'
                    && ($context['email'] ?? null) === 'admin@example.test'
                    && array_key_exists('ip', $context)
                    && ! str_contains($encoded, 'WrongPassword')
                    && ! array_key_exists('password', $context);
            });

        // Successful Admin login
        $this->post(route('login'), [
            'email' => 'admin@example.test',
            'password' => 'SuperSecretPassword!99',
        ])->assertRedirect(route('admin.dashboard'));

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $event, array $context) use ($admin): bool {
                $encoded = json_encode($context) ?: '';

                return $event === 'admin.login.succeeded'
                    && ($context['admin_id'] ?? null) === $admin->id
                    && ($context['email'] ?? null) === 'admin@example.test'
                    && array_key_exists('ip', $context)
                    && ! str_contains($encoded, 'SuperSecretPassword')
                    && ! array_key_exists('password', $context);
            });
    }

    public function test_non_admin_failed_login_does_not_log_admin_login_failure(): void
    {
        Log::spy();

        User::factory()->create([
            'role' => UserRole::Customer,
            'email' => 'customer@example.test',
            'password' => 'CustomerPass!99',
        ]);

        $this->post(route('login'), [
            'email' => 'customer@example.test',
            'password' => 'WrongPass',
        ])->assertRedirect();

        Log::shouldNotHaveReceived('warning');
    }

    public function test_ticket_status_changes_are_logged_without_message_bodies(): void
    {
        Mail::fake();
        Queue::fake();
        Log::spy();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'status' => TicketStatus::Open,
        ]);

        // 1. Admin reply status change: Open -> In Progress (with secret-like reply body)
        $secretAdminReply = 'ISI_BALASAN_ADMIN_RAHASIA_XYZ';
        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => $secretAdminReply,
                'target_status' => TicketStatus::WaitingForCustomer->value,
            ])
            ->assertRedirect();

        // 2. Customer reply auto-transition: Waiting for Customer -> In Progress
        $secretCustomerReply = 'ISI_BALASAN_CUSTOMER_RAHASIA_ABC';
        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => $secretCustomerReply,
            ])
            ->assertRedirect();

        // 3. Admin manual status change: In Progress -> Resolved
        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), [
                'status' => TicketStatus::Resolved->value,
            ])
            ->assertRedirect();

        // 4. Customer manual close: Resolved -> Closed
        $this->actingAs($customer)
            ->post(route('tickets.close', $ticket))
            ->assertRedirect();

        // 5. Separate ticket for 7-day auto-close scheduler
        $staleTicket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'status' => TicketStatus::Resolved,
            'resolved_at' => now()->subHours(169),
        ]);

        $this->artisan('askan:auto-close-resolved')->assertSuccessful();

        $assertNoBodyLeak = function (array $context) use ($secretAdminReply, $secretCustomerReply): bool {
            $encoded = json_encode($context) ?: '';

            return ! str_contains($encoded, $secretAdminReply)
                && ! str_contains($encoded, $secretCustomerReply)
                && ! array_key_exists('body', $context);
        };

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.status.changed'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['from_status'] ?? null) === TicketStatus::Open->value
                && ($ctx['to_status'] ?? null) === TicketStatus::WaitingForCustomer->value
                && ($ctx['trigger'] ?? null) === 'admin_reply'
                && $assertNoBodyLeak($ctx))
            ->once();

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.status.changed'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['from_status'] ?? null) === TicketStatus::WaitingForCustomer->value
                && ($ctx['to_status'] ?? null) === TicketStatus::InProgress->value
                && ($ctx['trigger'] ?? null) === 'customer_reply'
                && $assertNoBodyLeak($ctx))
            ->once();

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.status.changed'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['from_status'] ?? null) === TicketStatus::InProgress->value
                && ($ctx['to_status'] ?? null) === TicketStatus::Resolved->value
                && ($ctx['trigger'] ?? null) === 'admin_manual'
                && $assertNoBodyLeak($ctx))
            ->once();

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.status.changed'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['from_status'] ?? null) === TicketStatus::Resolved->value
                && ($ctx['to_status'] ?? null) === TicketStatus::Closed->value
                && ($ctx['trigger'] ?? null) === 'customer_close'
                && $assertNoBodyLeak($ctx))
            ->once();

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.status.changed'
                && ($ctx['ticket_code'] ?? null) === $staleTicket->ticket_code
                && ($ctx['from_status'] ?? null) === TicketStatus::Resolved->value
                && ($ctx['to_status'] ?? null) === TicketStatus::Closed->value
                && ($ctx['actor_type'] ?? null) === ClosedByType::System->value
                && ($ctx['trigger'] ?? null) === 'auto_close_7d'
                && $assertNoBodyLeak($ctx))
            ->once();
    }

    public function test_customer_suspend_and_unsuspend_are_logged(): void
    {
        Log::spy();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($admin)
            ->post(route('admin.customers.suspend', $customer))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.customers.unsuspend', $customer))
            ->assertRedirect();

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $event, array $ctx) => $event === 'customer.suspended'
                && ($ctx['customer_id'] ?? null) === $customer->id
                && ($ctx['admin_id'] ?? null) === $admin->id);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $event, array $ctx) => $event === 'customer.unsuspended'
                && ($ctx['customer_id'] ?? null) === $customer->id
                && ($ctx['admin_id'] ?? null) === $admin->id);
    }

    public function test_spam_archive_and_restore_are_logged(): void
    {
        Log::spy();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tickets.destroy', $ticket))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.tickets.restore', $ticket))
            ->assertRedirect();

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.spam.archived'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['admin_id'] ?? null) === $admin->id);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $event, array $ctx) => $event === 'ticket.spam.restored'
                && ($ctx['ticket_code'] ?? null) === $ticket->ticket_code
                && ($ctx['admin_id'] ?? null) === $admin->id);
    }

    public function test_queue_job_failure_is_logged_without_payload_or_secrets(): void
    {
        Log::spy();

        $job = $this->createMock(Job::class);
        $job->method('getQueue')->willReturn('emails');
        $job->method('resolveName')->willReturn('App\\Mail\\CustomerAdminRepliedMail');
        $job->method('payload')->willReturn(['secret_token' => 'SHOULD_NOT_BE_LOGGED']);

        event(new JobFailed(
            connectionName: 'database',
            job: $job,
            exception: new RuntimeException('SMTP connection timed out'),
        ));

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $event, array $context): bool {
                $encoded = json_encode($context) ?: '';

                return $event === 'queue.job.failed'
                    && ($context['connection'] ?? null) === 'database'
                    && ($context['queue'] ?? null) === 'emails'
                    && ($context['job'] ?? null) === 'App\\Mail\\CustomerAdminRepliedMail'
                    && ($context['exception'] ?? null) === RuntimeException::class
                    && ($context['message'] ?? null) === 'SMTP connection timed out'
                    && ! str_contains($encoded, 'SHOULD_NOT_BE_LOGGED')
                    && ! array_key_exists('payload', $context);
            });
    }
}
