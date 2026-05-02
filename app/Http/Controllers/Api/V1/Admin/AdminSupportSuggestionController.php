<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupportSuggestionResource;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSupportSuggestionController extends Controller
{
    public function __construct(
        private SupportTicketAdminService $support,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);
        $status = $request->filled('status') ? (string) $request->query('status') : null;
        $paginator = $this->support->paginateSuggestions($perPage, $status);

        return response()->success(SupportSuggestionResource::collection($paginator));
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $suggestion = SupportSuggestion::query()->where('uuid', $uuid)->first();
        if (! $suggestion) {
            return response()->notFound('Suggestion not found.');
        }

        $data = $request->validate([
            'admin_response' => ['required', 'string', 'max:10000'],
        ]);

        if ($suggestion->admin_response !== null && trim((string) $suggestion->admin_response) !== '') {
            return response()->unprocessableEntity('This suggestion already has a response.');
        }

        $this->support->applySuggestionAnswer($suggestion, $data['admin_response'], $request->user());
        $suggestion->refresh();

        return response()->success(new SupportSuggestionResource($suggestion), 'Suggestion answered.');
    }
}
