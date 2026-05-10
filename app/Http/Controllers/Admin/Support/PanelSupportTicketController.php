<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Support;

use App\Enums\SupportTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PanelSupportTicketController extends Controller
{
    public function __construct(
        private SupportTicketAdminService $supportTickets,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max((int) $request->input('per_page', 25), 1), 75);
        $status = $request->string('status')->toString() ?: null;

        $paginator = $this->supportTickets->paginateTickets($perPage, $status);

        return Inertia::render('Admin/Support/Tickets/Index', [
            'ticketsPaginator' => $paginator,
            'filters' => ['status' => $status ?? '', 'per_page' => $perPage],
        ]);
    }

    public function show(string $uuid): Response
    {
        $ticket = SupportTicket::query()->where('uuid', $uuid)->with(['user:id,name,phone,avatar'])->firstOrFail();

        return Inertia::render('Admin/Support/Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'uuid' => $ticket->uuid,
                'category' => $ticket->category,
                'subject' => $ticket->subject,
                'body' => $ticket->body,
                'status' => $ticket->status instanceof SupportTicketStatus ? $ticket->status->value : (string) $ticket->status,
                'admin_reply' => $ticket->admin_reply,
                'admin_replied_at' => optional($ticket->admin_replied_at)->toIso8601String(),
                'created_at' => optional($ticket->created_at)->toIso8601String(),
                'updated_at' => optional($ticket->updated_at)->toIso8601String(),
                'user' => $ticket->user
                    ? ['id' => $ticket->user->id, 'name' => $ticket->user->name, 'phone' => $ticket->user->phone]
                    : null,
            ],
            'ticketStatuses' => collect(SupportTicketStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => ucfirst(str_replace('_', ' ', $c->value))])->all(),
        ]);
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $ticket = SupportTicket::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'admin_reply' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'status' => ['sometimes', 'nullable', Rule::enum(SupportTicketStatus::class)],
        ]);

        if (! array_key_exists('admin_reply', $data) && ! array_key_exists('status', $data)) {
            return redirect()->back()->withErrors(['form' => 'Provide admin_reply and/or status.']);
        }

        $adminReply = array_key_exists('admin_reply', $data) ? ($data['admin_reply'] ?? '') : null;
        /** @var SupportTicketStatus|null $status */
        $status = $data['status'] ?? null;

        $this->supportTickets->applyTicketUpdates($ticket, $adminReply, $status, null, $admin);

        return redirect()->back()->with('success', 'Ticket updated.');
    }
}
