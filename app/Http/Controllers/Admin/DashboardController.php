<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InternalPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $metrics = [
            'open' => Ticket::query()->where('status', TicketStatus::Open)->count(),
            'in_progress' => Ticket::query()->where('status', TicketStatus::InProgress)->count(),
            'waiting_for_customer' => Ticket::query()->where('status', TicketStatus::WaitingForCustomer)->count(),
            'needs_response' => Ticket::query()
                ->whereIn('status', [TicketStatus::Open, TicketStatus::InProgress])
                ->where(fn ($query) => $query
                    ->where('last_message_by_role', UserRole::Customer)
                    ->orWhereNull('last_message_by_role'))
                ->count(),
        ];

        $tabParam = $request->query('tab');
        $tab = in_array($tabParam, ['closed', 'spam'], true) ? $tabParam : 'active';
        $search = trim((string) $request->query('q', ''));
        $statusFilter = $request->query('status');
        $categoryFilter = $request->query('category_id');
        $priorityFilter = $request->query('internal_priority');

        $selectedStatus = $tab === 'active'
            && is_string($statusFilter)
            && in_array($statusFilter, TicketStatus::activeValues(), true)
                ? $statusFilter
                : '';

        $selectedCategoryId = is_numeric($categoryFilter) && (int) $categoryFilter > 0
            ? (int) $categoryFilter
            : null;

        $selectedPriority = is_string($priorityFilter)
            && InternalPriority::tryFrom($priorityFilter) !== null
                ? $priorityFilter
                : '';

        $tickets = Ticket::query()
            ->with(['user', 'category'])
            ->when(
                $tab === 'spam',
                fn ($query) => $query
                    ->onlyTrashed()
                    ->orderByDesc('deleted_at')
                    ->orderByDesc('id'),
                fn ($query) => $query->when(
                    $tab === 'closed',
                    fn ($sub) => $sub
                        ->where('status', TicketStatus::Closed)
                        ->orderByDesc('closed_at')
                        ->orderByDesc('id'),
                    fn ($sub) => $sub
                        ->whereIn('status', TicketStatus::activeValues())
                        ->when($selectedStatus !== '', fn ($statusQuery) => $statusQuery->where('status', $selectedStatus))
                        ->orderByRaw("CASE tickets.internal_priority WHEN 'high' THEN 3 WHEN 'normal' THEN 2 WHEN 'low' THEN 1 ELSE 0 END DESC")
                        ->orderBy('last_message_at')
                        ->orderBy('id'),
                ),
            )
            ->when($selectedCategoryId !== null, fn ($query) => $query->where('category_id', $selectedCategoryId))
            ->when($selectedPriority !== '', fn ($query) => $query->where('internal_priority', $selectedPriority))
            ->when($search !== '', function ($query) use ($search): void {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($needle): void {
                    $sub->whereRaw('LOWER(tickets.ticket_code) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(tickets.subject) LIKE ?', [$needle])
                        ->orWhereHas('user', function ($userQuery) use ($needle): void {
                            $userQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                                ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
                        });
                });
            })
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'tab' => $tab,
            'tickets' => $tickets,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'status' => $selectedStatus,
                'category_id' => $selectedCategoryId,
                'internal_priority' => $selectedPriority,
            ],
        ]);
    }
}
