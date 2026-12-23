<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CustomerModerationService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerModerationService $moderationService,
        private readonly TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->withCount([
                'tickets as active_tickets_count' => fn ($query) => $query->activeForQuota(),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($needle): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function show(User $customer): View
    {
        abort_unless($customer->isCustomer(), 404);

        $activeCount = $this->ticketService->activeTicketCount($customer);

        $tickets = Ticket::withTrashed()
            ->where('user_id', $customer->id)
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'activeCount' => $activeCount,
            'tickets' => $tickets,
        ]);
    }

    public function suspend(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $this->moderationService->suspend($customer, $request->user());

        return back()->with('status', "Akun Customer \"{$customer->name}\" telah ditangguhkan (Suspended). Seluruh riwayat Ticket tetap dipertahankan.");
    }

    public function unsuspend(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $this->moderationService->unsuspend($customer, $request->user());

        return back()->with('status', "Penangguhan akun Customer \"{$customer->name}\" telah dicabut. Customer kini dapat masuk kembali.");
    }
}
