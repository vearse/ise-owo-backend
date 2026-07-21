<?php

declare(strict_types=1);

namespace App\Services\PreBooking;

use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
use App\Enums\PreBookingInquiryStatus;
use App\Enums\UserType;
use App\Models\AppSetting;
use App\Models\Conversation;
use App\Models\ConversationKey;
use App\Models\Job;
use App\Models\Message;
use App\Models\PreBookingInquiry;
use App\Models\PreBookingMessageFlag;
use App\Models\Service;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\CustomerWorkspace;
use App\Notifications\PreBooking\PreBookingExpiryNudgeNotification;
use App\Notifications\PreBooking\PreBookingMessageReceivedNotification;
use App\Services\Chat\ContactInfoFilter;
use App\Services\Chat\ConversationService;
use App\Services\Chat\MessageEncryptionService;
use App\Services\Chat\MessageService;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PreBookingInquiryService
{
    public function __construct(
        private ContactInfoFilter $contactFilter,
        private MessageService $messages,
        private MessageEncryptionService $encryption,
        private ConversationService $conversations,
    ) {}

    public function assertEnabled(): void
    {
        if (! (bool) config('pre_booking_chat.enabled', true)) {
            throw new HttpException(404, 'Pre-booking chat is not available.');
        }
    }

    /**
     * @param  array{
     *   artisan_id?: int|null,
     *   artisan_username?: string|null,
     *   service_id?: int|null,
     *   service_category_id?: int|null,
     *   opening_message?: string|null,
     *   customer_area?: string|null,
     *   customer_lga_id?: int|null,
     * }  $input
     */
    public function startOrResume(User $customer, array $input): PreBookingInquiry
    {
        $this->assertEnabled();

        $artisan = $this->resolveArtisan($input);
        if ((int) $artisan->id === (int) $customer->id) {
            throw ValidationException::withMessages([
                'artisan_id' => ['You cannot message yourself.'],
            ]);
        }

        $serviceId = isset($input['service_id']) ? (int) $input['service_id'] : null;
        $categoryId = isset($input['service_category_id']) ? (int) $input['service_category_id'] : null;

        if ($serviceId !== null) {
            $service = Service::query()->where('id', $serviceId)->where('is_active', true)->first();
            if (! $service instanceof Service) {
                throw ValidationException::withMessages(['service_id' => ['Service not found.']]);
            }
            $categoryId = (int) $service->service_category_id;
        }

        $open = $this->findOpenInquiry((int) $customer->id, (int) $artisan->id, $serviceId, $categoryId);

        if ($open instanceof PreBookingInquiry) {
            if (! empty($input['opening_message'])) {
                $this->sendMessage($open, $customer, (string) $input['opening_message']);
                $open->refresh();
            }

            return $open->load($this->defaultRelations());
        }

        $this->assertCustomerOpenCap((int) $customer->id);

        $now = now();
        $hours = $this->inactivityHours();

        $inquiry = DB::transaction(function () use ($customer, $artisan, $serviceId, $categoryId, $input, $now, $hours): PreBookingInquiry {
            $inquiry = PreBookingInquiry::query()->create([
                'customer_id' => $customer->id,
                'artisan_id' => $artisan->id,
                'service_id' => $serviceId,
                'service_category_id' => $categoryId,
                'customer_area' => $input['customer_area'] ?? null,
                'customer_lga_id' => $input['customer_lga_id'] ?? null,
                'status' => PreBookingInquiryStatus::Active,
                'customer_exchange_count' => 0,
                'artisan_reply_count' => 0,
                'last_activity_at' => $now,
                'expires_at' => $now->copy()->addHours($hours),
            ]);

            $conversation = Conversation::query()->create([
                'type' => ConversationType::PreBooking,
                'job_id' => null,
                'pre_booking_inquiry_id' => $inquiry->id,
                'customer_id' => $customer->id,
                'artisan_id' => $artisan->id,
                'status' => ConversationStatus::Active,
                'last_message_at' => $now,
            ]);

            $rawKey = $this->encryption->generateRawKey();
            ConversationKey::query()->create([
                'conversation_id' => $conversation->id,
                'encrypted_key' => $this->encryption->wrapConversationKey($rawKey),
            ]);

            $inquiry->update(['conversation_id' => $conversation->id]);

            return $inquiry->fresh($this->defaultRelations());
        });

        if (! empty($input['opening_message'])) {
            $this->sendMessage($inquiry, $customer, (string) $input['opening_message']);
            $inquiry->refresh();
        }

        return $inquiry->load($this->defaultRelations());
    }

    public function sendMessage(PreBookingInquiry $inquiry, User $sender, string $body): Message
    {
        $this->assertEnabled();

        if (! $inquiry->isParticipant((int) $sender->id)) {
            abort(403, 'Not a participant.');
        }

        $status = $inquiry->status instanceof PreBookingInquiryStatus
            ? $inquiry->status
            : PreBookingInquiryStatus::from((string) $inquiry->status);

        if (in_array($status, [
            PreBookingInquiryStatus::Expired,
            PreBookingInquiryStatus::Converted,
            PreBookingInquiryStatus::Closed,
        ], true)) {
            throw ValidationException::withMessages([
                'inquiry' => ['This inquiry is no longer open for messages.'],
            ]);
        }

        $isCustomer = (int) $sender->id === (int) $inquiry->customer_id;
        $max = (int) config('pre_booking_chat.max_customer_exchanges', 3);

        if ($isCustomer) {
            if ($status !== PreBookingInquiryStatus::Active || (int) $inquiry->customer_exchange_count >= $max) {
                $this->abortPreBookingSend(
                    'You have used all pre-booking questions. Book to continue chatting.',
                    'book_required',
                    ['book_required' => true],
                );
            }
        } elseif (! in_array($status, [PreBookingInquiryStatus::Active, PreBookingInquiryStatus::Exhausted], true)) {
            throw ValidationException::withMessages([
                'inquiry' => ['This inquiry is not open for replies.'],
            ]);
        }

        $reasons = $this->contactFilter->blockedReasons($body);
        if ($reasons !== []) {
            $this->logContactFlag($inquiry, $sender, $body, $reasons);
            $this->abortPreBookingSend(ContactInfoFilter::USER_MESSAGE, 'contact_blocked');
        }

        $inquiry->loadMissing('conversation');
        $conversation = $inquiry->conversation;
        if (! $conversation instanceof Conversation) {
            throw ValidationException::withMessages([
                'inquiry' => ['Conversation is missing for this inquiry.'],
            ]);
        }

        $message = $this->messages->sendText($conversation, $sender, $body);

        $now = now();
        $hours = $this->inactivityHours();

        $updates = [
            'last_activity_at' => $now,
            'expires_at' => $now->copy()->addHours($hours),
            'expiry_nudge_sent_at' => null,
        ];

        if ($isCustomer) {
            $newCount = (int) $inquiry->customer_exchange_count + 1;
            $updates['customer_exchange_count'] = $newCount;
            if ($newCount >= $max) {
                $updates['status'] = PreBookingInquiryStatus::Exhausted;
            }
        } else {
            $updates['artisan_reply_count'] = (int) $inquiry->artisan_reply_count + 1;
        }

        $inquiry->update($updates);

        $recipientId = $isCustomer ? (int) $inquiry->artisan_id : (int) $inquiry->customer_id;
        $recipient = User::query()->find($recipientId);
        if ($recipient instanceof User) {
            NotificationTopicGate::notify(
                $recipient,
                UserSetting::NOTIFICATION_PRE_BOOKING_MESSAGES,
                new PreBookingMessageReceivedNotification($inquiry->fresh(), $message),
            );
        }

        return $message;
    }

    /**
     * @return LengthAwarePaginator<int, PreBookingInquiry>
     */
    public function listForUser(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $this->assertEnabled();

        $query = PreBookingInquiry::query()
            ->with($this->defaultRelations())
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id');

        if (CustomerWorkspace::mayActAsBookingCustomer($user)) {
            $query->where('customer_id', $user->id);
        } elseif ($user->user_type === UserType::Artisan) {
            $query->where('artisan_id', $user->id);
        } else {
            $query->where('customer_id', $user->id);
        }

        return $query->paginate(min(50, max(1, $perPage)));
    }

    public function findForUser(User $user, string $uuid): PreBookingInquiry
    {
        $this->assertEnabled();

        $inquiry = PreBookingInquiry::query()
            ->where('uuid', $uuid)
            ->with($this->defaultRelations())
            ->first();

        if (! $inquiry instanceof PreBookingInquiry) {
            abort(404, 'Inquiry not found.');
        }

        if (! $inquiry->isParticipant((int) $user->id)) {
            abort(403, 'Not a participant.');
        }

        return $inquiry;
    }

    /**
     * @return Collection<int, Message>
     */
    public function listMessages(PreBookingInquiry $inquiry, ?int $beforeId = null): Collection
    {
        $inquiry->loadMissing('conversation');
        $conversation = $inquiry->conversation;
        if (! $conversation instanceof Conversation) {
            return collect();
        }

        return $this->messages->listMessages($conversation, $beforeId);
    }

    public function markRead(PreBookingInquiry $inquiry, User $reader): int
    {
        $inquiry->loadMissing('conversation');
        $conversation = $inquiry->conversation;
        if (! $conversation instanceof Conversation) {
            return 0;
        }

        return $this->messages->markRead($conversation, $reader);
    }

    public function convertToJob(PreBookingInquiry $inquiry, Job $job): PreBookingInquiry
    {
        if ((int) $inquiry->customer_id !== (int) $job->customer_id) {
            return $inquiry;
        }

        $artisanId = $job->artisan_id ?? $job->target_artisan_id;
        if ($artisanId === null || (int) $artisanId !== (int) $inquiry->artisan_id) {
            return $inquiry;
        }

        $status = $inquiry->status instanceof PreBookingInquiryStatus
            ? $inquiry->status
            : PreBookingInquiryStatus::from((string) $inquiry->status);

        if (in_array($status, [PreBookingInquiryStatus::Converted, PreBookingInquiryStatus::Closed], true)) {
            return $inquiry;
        }

        $inquiry->update([
            'status' => PreBookingInquiryStatus::Converted,
            'converted_job_id' => $job->id,
        ]);

        if ($inquiry->conversation_id) {
            Conversation::query()->whereKey($inquiry->conversation_id)->update([
                'status' => ConversationStatus::Closed,
                'closed_at' => now(),
            ]);
        }

        $this->conversations->openForJob($job);

        return $inquiry->fresh($this->defaultRelations());
    }

    /**
     * Auto-link open inquiry for customer+artisan (+ optional service) when a job is published/accepted.
     */
    public function convertMatchingForJob(Job $job): void
    {
        if (! (bool) config('pre_booking_chat.enabled', true)) {
            return;
        }

        $customerId = $job->customer_id;
        $artisanId = $job->artisan_id ?? $job->target_artisan_id;
        if ($customerId === null || $artisanId === null) {
            return;
        }

        $serviceId = $job->service_id !== null ? (int) $job->service_id : null;
        $categoryId = $job->service_category_id !== null ? (int) $job->service_category_id : null;

        $inquiry = $this->findOpenInquiry((int) $customerId, (int) $artisanId, $serviceId, $categoryId);

        if (! $inquiry instanceof PreBookingInquiry && $serviceId !== null) {
            // Fall back to latest open with same artisan (any service)
            $inquiry = PreBookingInquiry::query()
                ->where('customer_id', $customerId)
                ->where('artisan_id', $artisanId)
                ->whereIn('status', PreBookingInquiryStatus::openValues())
                ->orderByDesc('last_activity_at')
                ->first();
        }

        if ($inquiry instanceof PreBookingInquiry) {
            $this->convertToJob($inquiry, $job);
        }
    }

    public function expireStale(): int
    {
        $now = now();

        return PreBookingInquiry::query()
            ->whereIn('status', PreBookingInquiryStatus::openValues())
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->update(['status' => PreBookingInquiryStatus::Expired->value]);
    }

    public function sendExpiryNudges(): int
    {
        $hoursBefore = $this->expiryNudgeHoursBefore();
        $windowStart = now();
        $windowEnd = now()->addHours($hoursBefore);

        $inquiries = PreBookingInquiry::query()
            ->whereIn('status', PreBookingInquiryStatus::openValues())
            ->whereNull('expiry_nudge_sent_at')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$windowStart, $windowEnd])
            ->with(['customer', 'artisan'])
            ->get();

        $sent = 0;
        foreach ($inquiries as $inquiry) {
            $customer = $inquiry->customer;
            if ($customer instanceof User) {
                NotificationTopicGate::notify(
                    $customer,
                    UserSetting::NOTIFICATION_PRE_BOOKING_MESSAGES,
                    new PreBookingExpiryNudgeNotification($inquiry),
                );
            }
            $inquiry->update(['expiry_nudge_sent_at' => now()]);
            $sent++;
        }

        return $sent;
    }

    /**
     * @param  array{artisan_id?: int|null, artisan_username?: string|null}  $input
     */
    private function resolveArtisan(array $input): User
    {
        if (! empty($input['artisan_id'])) {
            $user = User::query()->find((int) $input['artisan_id']);
        } elseif (! empty($input['artisan_username'])) {
            $raw = trim((string) $input['artisan_username']);
            // Numeric identifiers may be user id (profile routes accept either).
            if ($raw !== '' && ctype_digit($raw)) {
                $user = User::query()->find((int) $raw);
            } else {
                $user = User::query()
                    ->whereRaw('LOWER(username) = ?', [mb_strtolower($raw)])
                    ->first();
            }
        } else {
            throw ValidationException::withMessages([
                'artisan_id' => ['An artisan is required.'],
            ]);
        }

        if (! $user instanceof User || $user->user_type !== UserType::Artisan) {
            throw ValidationException::withMessages([
                'artisan_id' => ['Artisan not found.'],
            ]);
        }

        return $user;
    }

    private function findOpenInquiry(
        int $customerId,
        int $artisanId,
        ?int $serviceId,
        ?int $categoryId,
    ): ?PreBookingInquiry {
        $query = PreBookingInquiry::query()
            ->where('customer_id', $customerId)
            ->where('artisan_id', $artisanId)
            ->whereIn('status', PreBookingInquiryStatus::openValues());

        if ($serviceId !== null) {
            $query->where('service_id', $serviceId);
        } elseif ($categoryId !== null) {
            $query->whereNull('service_id')->where('service_category_id', $categoryId);
        } else {
            $query->whereNull('service_id')->whereNull('service_category_id');
        }

        return $query->orderByDesc('id')->first();
    }

    private function assertCustomerOpenCap(int $customerId): void
    {
        $max = (int) config('pre_booking_chat.max_open_inquiries_per_customer', 5);
        $open = PreBookingInquiry::query()
            ->where('customer_id', $customerId)
            ->whereIn('status', PreBookingInquiryStatus::openValues())
            ->count();

        if ($open >= $max) {
            throw ValidationException::withMessages([
                'inquiry' => ["You can have at most {$max} open pre-booking conversations. Finish or book to continue."],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function abortPreBookingSend(string $message, string $code, array $extra = []): never
    {
        throw new HttpResponseException(response()->json(array_merge([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => [
                'body' => [$message],
            ],
        ], $extra), 422));
    }

    /**
     * @param  list<string>  $reasons
     */
    private function logContactFlag(PreBookingInquiry $inquiry, User $user, string $body, array $reasons): void
    {
        $snippet = mb_substr(trim($body), 0, 120);

        PreBookingMessageFlag::query()->create([
            'pre_booking_inquiry_id' => $inquiry->id,
            'user_id' => $user->id,
            'reason_codes' => $reasons,
            'body_hash' => hash('sha256', $body),
            'body_snippet' => $snippet,
        ]);
    }

    public function closeByParticipant(PreBookingInquiry $inquiry, User $actor): PreBookingInquiry
    {
        if (! $inquiry->isParticipant((int) $actor->id)) {
            throw new HttpException(403, 'You cannot close this conversation.');
        }

        $status = $inquiry->status instanceof PreBookingInquiryStatus
            ? $inquiry->status
            : PreBookingInquiryStatus::from((string) $inquiry->status);

        if (! in_array($status, [PreBookingInquiryStatus::Active, PreBookingInquiryStatus::Exhausted], true)) {
            throw ValidationException::withMessages([
                'inquiry' => ['This conversation cannot be closed in its current state.'],
            ]);
        }

        $inquiry->update(['status' => PreBookingInquiryStatus::Closed]);

        if ($inquiry->conversation_id) {
            Conversation::query()->whereKey($inquiry->conversation_id)->update([
                'status' => ConversationStatus::Closed,
                'closed_at' => now(),
            ]);
        }

        return $inquiry->fresh($this->defaultRelations());
    }

    private function inactivityHours(): int
    {
        $fromSetting = AppSetting::getInt(AppSetting::KEY_PRE_BOOKING_INACTIVITY_HOURS, 0);
        if ($fromSetting > 0) {
            return $fromSetting;
        }

        return max(1, (int) config('pre_booking_chat.inactivity_hours', 72));
    }

    private function expiryNudgeHoursBefore(): int
    {
        $fromSetting = AppSetting::getInt(AppSetting::KEY_PRE_BOOKING_EXPIRY_NUDGE_HOURS, 0);
        if ($fromSetting > 0) {
            return $fromSetting;
        }

        return max(1, (int) config('pre_booking_chat.expiry_nudge_hours_before', 12));
    }

    /**
     * @return list<string>
     */
    private function defaultRelations(): array
    {
        return [
            'customer',
            'artisan',
            'service',
            'serviceCategory',
            'conversation',
            'convertedJob',
        ];
    }
}
