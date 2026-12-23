<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ticket;
use App\Services\AttachmentService;
use App\Services\MarkdownRenderer;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
        private readonly MarkdownRenderer $markdown,
        private readonly AttachmentService $attachmentService,
    ) {}

    public function index(Request $request): View
    {
        $customer = $request->user();
        $activeCount = $this->ticketService->activeTicketCount($customer);
        $quota = $customer->active_ticket_quota;
        $hasActiveCategories = Category::query()->active()->exists();

        $tickets = Ticket::query()
            ->where('user_id', $customer->id)
            ->with('category')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('tickets.index', [
            'tickets' => $tickets,
            'activeCount' => $activeCount,
            'quota' => $quota,
            'isVerified' => $customer->hasVerifiedEmail(),
            'isQuotaFull' => $activeCount >= $quota,
            'hasActiveCategories' => $hasActiveCategories,
        ]);
    }

    public function create(Request $request): View
    {
        $customer = $request->user();
        $activeCount = $this->ticketService->activeTicketCount($customer);
        $quota = $customer->active_ticket_quota;
        $categories = Category::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('tickets.create', [
            'categories' => $categories,
            'activeCount' => $activeCount,
            'quota' => $quota,
            'isVerified' => $customer->hasVerifiedEmail(),
            'isQuotaFull' => $activeCount >= $quota,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            array_merge([
                'category_id' => ['required', 'integer'],
                'subject' => ['required', 'string', 'max:255'],
                'body' => ['required', 'string', 'max:10000'],
            ], $this->attachmentService->rules()),
            array_merge([
                'category_id.required' => 'Kategori wajib dipilih.',
                'category_id.integer' => 'Kategori tidak valid.',
                'subject.required' => 'Subjek Ticket wajib diisi.',
                'subject.max' => 'Subjek Ticket maksimal 255 karakter.',
                'body.required' => 'Deskripsi awal wajib diisi.',
                'body.max' => 'Deskripsi awal maksimal 10.000 karakter.',
            ], $this->attachmentService->messages()),
        );

        $ticket = $this->ticketService->createTicket(
            customer: $request->user(),
            categoryId: (int) $validated['category_id'],
            subject: $validated['subject'],
            openingBody: $validated['body'],
            attachments: $request->file('attachments', []),
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->ticket_code} berhasil dibuat.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $this->ticketService->markAsRead($ticket, $request->user());

        $ticket->load(['category', 'messages.user', 'messages.attachments']);

        $renderedMessages = $ticket->messages->map(fn ($message) => [
            'message' => $message,
            'html' => $this->markdown->render($message->body),
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'renderedMessages' => $renderedMessages,
        ]);
    }

    public function storeMessage(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('reply', $ticket);

        $validated = $request->validate(
            array_merge([
                'body' => ['required', 'string', 'max:10000'],
            ], $this->attachmentService->rules()),
            array_merge([
                'body.required' => 'Isi balasan Message wajib diisi.',
                'body.max' => 'Isi balasan Message maksimal 10.000 karakter.',
            ], $this->attachmentService->messages()),
        );

        $this->ticketService->postCustomerReply(
            ticket: $ticket,
            customer: $request->user(),
            body: $validated['body'],
            attachments: $request->file('attachments', []),
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'Balasan berhasil dikirim.');
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('close', $ticket);

        $ticket = $this->ticketService->closeByCustomer(
            ticket: $ticket,
            customer: $request->user(),
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->ticket_code} telah ditutup (Closed). Kuota Active Ticket Anda kini telah dibebaskan.");
    }
}
