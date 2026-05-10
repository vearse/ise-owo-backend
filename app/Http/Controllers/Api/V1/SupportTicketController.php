<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SupportTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $q = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $paginator = $q->paginate($perPage);

        return response()->success(SupportTicketResource::collection($paginator));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:128'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $ticket = SupportTicket::query()->create([
            ...$data,
            'user_id' => $request->user()->id,
            'status' => SupportTicketStatus::Open,
        ]);

        return response()->created(new SupportTicketResource($ticket), 'Support ticket submitted.');
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $ticket = SupportTicket::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->with(['attachments'])
            ->first();

        if (! $ticket) {
            return response()->notFound('Ticket not found.');
        }

        return response()->success(new SupportTicketResource($ticket));
    }
}
