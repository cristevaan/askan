<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InternalPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Services\AttachmentService;
use App\Services\MarkdownRenderer;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
        private readonly MarkdownRenderer $markdown,
        private readonly AttachmentService $attachmentService,
    ) {}

    public function show(Request $request, Ticket $ticket): View
    {
        $this->ticketService->markAsRead($ticket, $request->user());

        $ticket->load(['user', 'category', 'messages.user', 'messages.attachments', 'internalNotes.admin']);

        $renderedMessages = $ticket->messages->map(fn ($message) => [
            'message' => $message,
            'html' => $this->markdown->render($message->body),
        ]);

        $categories = Category::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($ticket->category_id))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $defaultTargetStatus = $ticket->status === TicketStatus::Open
            ? TicketStatus::InProgress
            : $ticket->status;

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'renderedMessages' => $renderedMessages,
            'categories' => $categories,
            'defaultTargetStatus' => $defaultTargetStatus,
        ]);
    }

    public function storeMessage(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate(
            array_merge([
                'body' => ['required', 'string', 'max:10000'],
                'target_status' => ['nullable', Rule::enum(TicketStatus::class)],
            ], $this->attachmentService->rules()),
            array_merge([
                'body.required' => 'Isi balasan Message wajib diisi.',
                'body.max' => 'Isi balasan Message maksimal 10.000 karakter.',
                'target_status.enum' => 'Status tujuan tidak valid.',
            ], $this->attachmentService->messages()),
        );

        $targetStatus = isset($validated['target_status']) && $validated['target_status'] !== ''
            ? TicketStatus::from($validated['target_status'])
            : null;

        $this->ticketService->postAdminReply(
            ticket: $ticket,
            admin: $request->user(),
            body: $validated['body'],
            targetStatus: $targetStatus,
            attachments: $request->file('attachments', []),
        );

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Balasan Admin berhasil dikirim.');
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::enum(TicketStatus::class)],
            'internal_priority' => ['sometimes', 'required', Rule::enum(InternalPriority::class)],
            'category_id' => ['sometimes', 'required', 'integer'],
        ], [
            'status.enum' => 'Status Ticket tidak valid.',
            'internal_priority.enum' => 'Internal Priority tidak valid.',
            'category_id.integer' => 'Kategori tidak valid.',
        ]);

        $ticket = $this->ticketService->updateByAdmin(
            ticket: $ticket,
            admin: $request->user(),
            attributes: $validated,
        );

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', "Perubahan triase Ticket {$ticket->ticket_code} berhasil disimpan.");
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ticketService->archiveAsSpam($ticket, $request->user());

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "Ticket {$ticket->ticket_code} telah diarsipkan sebagai spam.");
    }

    public function restore(Request $request, Ticket $ticket): RedirectResponse
    {
        $ticket = $this->ticketService->restoreFromSpam($ticket, $request->user());

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->ticket_code} berhasil dipulihkan dari spam.");
    }
}
