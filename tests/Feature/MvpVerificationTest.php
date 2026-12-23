<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Mail\CustomerAdminRepliedMail;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketInternalNote;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MvpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_endpoint_returns_200(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_core_views_render_without_n_plus_one_or_lazy_loading_violations(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customers = User::factory()->count(6)->create(['role' => UserRole::Customer]);
        $categories = Category::factory()->count(3)->create(['is_active' => true]);

        $primaryTicket = null;

        foreach ($customers as $index => $customer) {
            $ticket = Ticket::factory()->create([
                'user_id' => $customer->id,
                'category_id' => $categories[$index % 3]->id,
                'status' => TicketStatus::Open,
            ]);

            TicketMessage::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $customer->id,
                'sender_role' => UserRole::Customer,
            ]);

            TicketInternalNote::query()->create([
                'ticket_id' => $ticket->id,
                'admin_id' => $admin->id,
                'body' => "Catatan internal #{$index}",
            ]);

            $primaryTicket ??= $ticket;
        }

        // Also give the first customer multiple tickets to catch N+1 on tickets.index
        for ($i = 0; $i < 4; $i++) {
            Ticket::factory()->create([
                'user_id' => $customers[0]->id,
                'category_id' => $categories[$i % 3]->id,
                'status' => TicketStatus::Closed,
                'closed_at' => now()->subDays($i + 1),
            ]);
        }

        $pages = [
            [$customers[0], route('tickets.index'), 8],
            [$customers[0], route('tickets.show', $primaryTicket), 12],
            [$admin, route('admin.dashboard'), 12],
            [$admin, route('admin.tickets.show', $primaryTicket), 14],
            [$admin, route('admin.categories.index'), 6],
            [$admin, route('admin.customers.index'), 8],
            [$admin, route('admin.customers.show', $customers[0]), 8],
        ];

        foreach ($pages as [$user, $url, $maxQueries]) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->actingAs($user)->get($url)->assertOk();

            $queryCount = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(
                $maxQueries,
                $queryCount,
                "Query count too high on {$url}: {$queryCount} (max {$maxQueries}).",
            );
        }
    }

    public function test_admin_reply_email_never_leaks_internal_note_or_reply_body(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
            'status' => TicketStatus::Open,
            'customer_reply_notified_at' => null,
        ]);

        $internalNoteSecret = 'INTERNAL_NOTE_SECRET_DO_NOT_LEAK_7788';
        $replyBodySecret = 'ADMIN_REPLY_BODY_DO_NOT_INCLUDE_9911';

        TicketInternalNote::query()->create([
            'ticket_id' => $ticket->id,
            'admin_id' => $admin->id,
            'body' => $internalNoteSecret,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => $replyBodySecret,
                'target_status' => TicketStatus::InProgress->value,
            ])
            ->assertRedirect();

        Mail::assertQueued(CustomerAdminRepliedMail::class, function (CustomerAdminRepliedMail $mail) use ($customer, $internalNoteSecret, $replyBodySecret): bool {
            $rendered = $mail->render();
            $subject = $mail->envelope()->subject;

            return $mail->hasTo($customer->email)
                && ! str_contains($rendered, $internalNoteSecret)
                && ! str_contains($rendered, $replyBodySecret)
                && ! str_contains($subject, $internalNoteSecret)
                && ! str_contains($subject, $replyBodySecret);
        });
    }
}
