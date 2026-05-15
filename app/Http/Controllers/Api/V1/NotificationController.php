<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $paginator = $request->user()
            ->notifications()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (DatabaseNotification $n): array {
            $data = $n->data;
            if (is_string($data)) {
                $decoded = json_decode($data, true);
                $data = is_array($decoded) ? $decoded : [];
            }
            if (! is_array($data)) {
                $data = [];
            }

            return [
                'id' => $n->id,
                'type' => $n->type,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
                'data' => $data,
            ];
        });

        return response()->success([
            'items' => $items,
            'next_page_url' => $paginator->nextPageUrl(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'uuid'],
            'mark_all' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        if (! empty($data['mark_all'])) {
            $user->unreadNotifications->markAsRead();

            return response()->success(null, 'All notifications marked read');
        }

        if (! empty($data['id'])) {
            /** @var DatabaseNotification|null $n */
            $n = $user->notifications()->whereKey($data['id'])->first();
            if ($n && $n->read_at === null) {
                $n->markAsRead();
            }

            return response()->success(null, 'Notification marked read');
        }

        return response()->error('Provide id or mark_all', 422);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $count = $user->unreadNotifications()->count();

        return response()->success(['count' => $count]);
    }
}
