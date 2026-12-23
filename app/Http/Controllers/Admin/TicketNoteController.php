<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketInternalNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketNoteController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validateWithBag('note', [
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'body.required' => 'Isi Internal Note wajib diisi.',
            'body.max' => 'Isi Internal Note maksimal 10.000 karakter.',
        ]);

        $ticket->internalNotes()->create([
            'admin_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Internal Note berhasil ditambahkan.');
    }

    public function update(Request $request, Ticket $ticket, TicketInternalNote $note): RedirectResponse
    {
        abort_unless($note->ticket_id === $ticket->id, 404);

        $validated = $request->validateWithBag('note', [
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'body.required' => 'Isi Internal Note wajib diisi.',
            'body.max' => 'Isi Internal Note maksimal 10.000 karakter.',
        ]);

        $note->update([
            'body' => trim($validated['body']),
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Internal Note berhasil diperbarui.');
    }

    public function destroy(Ticket $ticket, TicketInternalNote $note): RedirectResponse
    {
        abort_unless($note->ticket_id === $ticket->id, 404);

        $note->delete();

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('status', 'Internal Note berhasil dihapus.');
    }
}
