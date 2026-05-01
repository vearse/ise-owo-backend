<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SupportSuggestionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SupportSuggestionResource;
use App\Models\SupportSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportSuggestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $q = SupportSuggestion::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $paginator = $q->paginate($perPage);

        return response()->success(SupportSuggestionResource::collection($paginator));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:128'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $suggestion = SupportSuggestion::query()->create([
            ...$data,
            'user_id' => $request->user()->id,
            'status' => SupportSuggestionStatus::Submitted,
        ]);

        return response()->created(new SupportSuggestionResource($suggestion), 'Suggestion submitted.');
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $suggestion = SupportSuggestion::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $suggestion) {
            return response()->notFound('Suggestion not found.');
        }

        return response()->success(new SupportSuggestionResource($suggestion));
    }
}
