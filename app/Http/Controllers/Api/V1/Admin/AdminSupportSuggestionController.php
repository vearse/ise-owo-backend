<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupportSuggestionResource;
use App\Models\SupportSuggestion;
use App\Services\Support\AdminSupportReplyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSupportSuggestionController extends Controller
{
    public function __construct(
        private AdminSupportReplyService $replies,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $q = SupportSuggestion::query()->with(['user'])->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $paginator = $q->paginate($perPage);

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

        $this->replies->replySuggestion($suggestion, $request->user(), $data['admin_response']);
        $suggestion->refresh();

        return response()->success(new SupportSuggestionResource($suggestion), 'Suggestion answered.');
    }
}
