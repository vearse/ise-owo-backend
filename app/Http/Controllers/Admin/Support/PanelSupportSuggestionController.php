<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Support;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SupportSuggestion;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class PanelSupportSuggestionController extends Controller
{
    public function __construct(
        private SupportTicketAdminService $supportTickets,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max((int) $request->input('per_page', 25), 1), 75);
        $status = $request->string('status')->toString() ?: null;

        $paginator = $this->supportTickets->paginateSuggestions($perPage, $status);

        return Inertia::render('Admin/Support/Suggestions/Index', [
            'suggestionsPaginator' => $paginator,
            'filters' => ['status' => $status ?? '', 'per_page' => $perPage],
        ]);
    }

    public function show(string $uuid): Response
    {
        $suggestion = SupportSuggestion::query()->where('uuid', $uuid)->with(['user:id,name,phone'])->firstOrFail();

        return Inertia::render('Admin/Support/Suggestions/Show', [
            'suggestion' => [
                'uuid' => $suggestion->uuid,
                'topic' => $suggestion->topic,
                'subject' => $suggestion->subject,
                'message' => $suggestion->message,
                'status' => $suggestion->status?->value ?? (string) $suggestion->status,
                'admin_response' => $suggestion->admin_response,
                'admin_responded_at' => optional($suggestion->admin_responded_at)->toIso8601String(),
                'created_at' => optional($suggestion->created_at)->toIso8601String(),
                'updated_at' => optional($suggestion->updated_at)->toIso8601String(),
                'user' => $suggestion->user
                    ? ['id' => $suggestion->user->id, 'name' => $suggestion->user->name]
                    : null,
            ],
        ]);
    }

    public function reply(Request $request, string $uuid): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $data = $request->validate([
            'admin_response' => ['required', 'string', 'max:10000'],
        ]);

        $suggestion = SupportSuggestion::query()->where('uuid', $uuid)->firstOrFail();

        if ($suggestion->admin_response !== null && trim((string) $suggestion->admin_response) !== '') {
            return redirect()->back()->withErrors(['admin_response' => 'Already answered.']);
        }

        $this->supportTickets->applySuggestionAnswerFromPanel($suggestion, $data['admin_response'], $admin);

        return redirect()->back()->with('success', 'Suggestion answered.');
    }
}
