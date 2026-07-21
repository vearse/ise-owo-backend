<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Http\Resources\PreBookingInquiryResource;
use App\Models\Job;
use App\Models\User;
use App\Services\Chat\MessageService;
use App\Services\PreBooking\PreBookingInquiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreBookingInquiryController extends Controller
{
    public function __construct(
        private PreBookingInquiryService $inquiries,
        private MessageService $messages,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $data = $request->validate([
            'artisan_id' => ['nullable', 'integer', 'required_without:artisan_username'],
            'artisan_username' => ['nullable', 'string', 'max:64', 'required_without:artisan_id'],
            'service_id' => ['nullable', 'integer'],
            'service_category_id' => ['nullable', 'integer'],
            'opening_message' => ['nullable', 'string', 'max:2000'],
            'customer_area' => ['nullable', 'string', 'max:191'],
            'customer_lga_id' => ['nullable', 'integer'],
        ]);

        $inquiry = $this->inquiries->startOrResume($user, $data);

        return response()->created(new PreBookingInquiryResource($inquiry), 'Inquiry ready.');
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $paginator = $this->inquiries->listForUser(
            $user,
            (int) $request->query('per_page', 20),
        );

        return response()->success([
            'items' => PreBookingInquiryResource::collection($paginator->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('view', $inquiry);

        return response()->success(new PreBookingInquiryResource($inquiry));
    }

    public function messages(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('view', $inquiry);

        $beforeId = $request->filled('before_id') ? (int) $request->query('before_id') : null;
        $messages = $this->inquiries->listMessages($inquiry, $beforeId);
        $conversation = $inquiry->conversation;

        if ($conversation !== null) {
            $messages->each(function ($message) use ($conversation): void {
                $message->setAttribute(
                    'decrypted_body',
                    $this->messages->decryptBody($message, $conversation),
                );
            });
        }

        return response()->success(MessageResource::collection($messages));
    }

    public function sendMessage(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('send', $inquiry);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = $this->inquiries->sendMessage($inquiry, $user, $data['body']);

        $inquiry->refresh()->load('conversation');
        $conversation = $inquiry->conversation;
        if ($conversation !== null) {
            $message->setAttribute(
                'decrypted_body',
                $this->messages->decryptBody($message, $conversation),
            );
        }

        return response()->created([
            'message' => new MessageResource($message),
            'inquiry' => new PreBookingInquiryResource($inquiry->load([
                'customer', 'artisan', 'service', 'serviceCategory', 'conversation', 'convertedJob',
            ])),
        ], 'Message sent.');
    }

    public function markRead(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('view', $inquiry);

        $updated = $this->inquiries->markRead($inquiry, $user);

        return response()->success(['marked_count' => $updated]);
    }

    public function convert(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('convert', $inquiry);

        $data = $request->validate([
            'job_uuid' => ['required', 'string', 'uuid'],
        ]);

        $job = Job::query()->where('uuid', $data['job_uuid'])->firstOrFail();
        if ((int) $job->customer_id !== (int) $user->id) {
            abort(403, 'Job does not belong to you.');
        }

        $inquiry = $this->inquiries->convertToJob($inquiry, $job);

        return response()->success(new PreBookingInquiryResource($inquiry), 'Inquiry linked to booking.');
    }

    public function close(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $inquiry = $this->inquiries->findForUser($user, $uuid);
        $this->authorize('close', $inquiry);

        $inquiry = $this->inquiries->closeByParticipant($inquiry, $user);

        return response()->success(new PreBookingInquiryResource($inquiry), 'Conversation closed.');
    }
}
