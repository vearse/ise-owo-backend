<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\SupportTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\Support\AdminSupportReplyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminSupportTicketController extends Controller
{
    public function __construct(
        private AdminSupportReplyService $replies,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $q = SupportTicket::query()->with(['user'])->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $paginator = $q->paginate($perPage);

        return response()->success(SupportTicketResource::collection($paginator));
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $ticket = SupportTicket::query()->where('uuid', $uuid)->first();
        if (! $ticket) {
            return response()->notFound('Ticket not found.');
        }

        $data = $request->validate([
            'admin_reply' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'status' => ['sometimes', 'nullable', Rule::enum(SupportTicketStatus::class)],
        ]);

        if (! array_key_exists('admin_reply', $data) && ! array_key_exists('status', $data)) {
            return response()->unprocessableEntity('Provide admin_reply and/or status.');
        }

        $adminReply = array_key_exists('admin_reply', $data) ? ($data['admin_reply'] ?? '') : null;
        /** @var SupportTicketStatus|null $status */
        $status = $data['status'] ?? null;

        $this->replies->updateTicket($ticket, $request->user(), $adminReply, $status);

        $ticket->refresh();

        return response()->success(new SupportTicketResource($ticket), 'Ticket updated.');
    }
}
