<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DirectUploadContext;
use App\Http\Controllers\Controller;
use App\Services\Audit\UserActivityLogger;
use App\Services\Kyc\KycService;
use App\Services\Media\DirectUploadConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KycController extends Controller
{
    public function __construct(
        private KycService $kyc,
        private DirectUploadConfirmationService $directUploads,
        private UserActivityLogger $activityLog,
    ) {}

    public function verifyNin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nin' => ['required', 'digits:11'],
        ], [
            'nin.digits' => 'Input a valid NIN',
        ]);

        $dto = $this->kyc->verifyNin($request->user(), $data['nin']);

        $this->activityLog->log($request->user(), 'kyc.nin_verified', $request->user(), [
            'status' => $dto->ninVerificationStatus,
        ], $request);

        return response()->success([
            'success' => $dto->success,
            'nin_verification_status' => $dto->ninVerificationStatus,
            'message' => $dto->message,
        ], $dto->message);
    }

    /** Persist NIN without external verification (MVP / stub). */
    public function saveNin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nin' => ['required', 'digits:11'],
        ], [
            'nin.digits' => 'Input a valid NIN',
        ]);

        $user = $request->user();
        $dto = $this->kyc->verifyNin($user, $data['nin']);
        $kyc = $user->fresh()->kyc;

        $this->activityLog->log($user, 'kyc.nin_submitted', $user, [
            'status' => $dto->ninVerificationStatus,
        ], $request);

        return response()->success([
            'success' => $dto->success,
            'nin_verification_status' => $dto->ninVerificationStatus,
            'message' => $dto->message,
            'kyc' => $kyc ? [
                'nin' => $kyc->nin,
                'nin_status' => $kyc->nin_status,
                'nin_verified' => $kyc->nin_verified,
            ] : null,
        ], $dto->message);
    }

    public function status(Request $request): JsonResponse
    {
        return response()->success($this->kyc->status($request->user()));
    }

    public function uploadAltId(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'public_id' => ['required', 'string', 'max:512'],
            'secure_url' => ['required', 'url', 'max:2048'],
            'bytes' => ['required', 'integer', 'min:1'],
            'resource_type' => ['required', 'string', 'in:image,raw'],
            'format' => ['required', 'string', 'max:64'],
            'alt_id_type' => ['required', 'string', Rule::in(['bvn', 'drivers_licence', 'voters_card', 'passport'])],
            'alt_id_number' => ['required', 'string', 'max:50'],
        ]);

        $result = $this->directUploads->confirm($request->user(), array_merge($payload, [
            'context' => DirectUploadContext::KycAltId->value,
        ]), $request->header('Idempotency-Key'));

        $this->activityLog->log($request->user(), 'kyc.alt_id_uploaded', $request->user(), [
            'alt_id_type' => $payload['alt_id_type'],
        ], $request);

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible */
        return response()->success(['kyc' => $result['kyc'] ?? []], 'Uploaded.');
    }

    public function uploadFacePhoto(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'public_id' => ['required', 'string', 'max:512'],
            'secure_url' => ['required', 'url', 'max:2048'],
            'bytes' => ['required', 'integer', 'min:1'],
            'resource_type' => ['required', 'string', 'in:image,raw'],
            'format' => ['required', 'string', 'max:64'],
        ]);

        $result = $this->directUploads->confirm($request->user(), array_merge($payload, [
            'context' => DirectUploadContext::KycFacePhoto->value,
        ]), $request->header('Idempotency-Key'));

        $this->activityLog->log($request->user(), 'kyc.face_photo_uploaded', $request->user(), null, $request);

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible */
        return response()->success(['face_photo' => $result['face_photo'] ?? null], 'Uploaded.');
    }

    public function verifyAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_location_id' => ['required', 'integer'],
        ]);

        try {
            $result = $this->kyc->submitAddressVerification($request->user(), (int) $data['user_location_id']);
        } catch (\RuntimeException $e) {
            return response()->error($e->getMessage(), 400);
        }

        $this->activityLog->log($request->user(), 'kyc.address_verification_started', $request->user(), [
            'user_location_id' => (int) $data['user_location_id'],
            'status' => $result['status'],
        ], $request);

        return response()->success([
            'reference_id' => $result['reference_id'],
            'status' => $result['status'],
            'user_location' => $result['user_location'],
        ], 'Address verification started.');
    }

    public function syncAddressVerification(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_location_id' => ['required', 'integer'],
        ]);

        try {
            $location = $this->kyc->syncAddressVerification($request->user(), (int) $data['user_location_id']);
        } catch (\InvalidArgumentException $e) {
            return response()->error($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return response()->error($e->getMessage(), 400);
        }

        $this->activityLog->log($request->user(), 'kyc.address_verification_synced', $request->user(), [
            'user_location_id' => (int) $data['user_location_id'],
            'address_verified' => $location->address_verified,
        ], $request);

        return response()->success([
            'user_location' => $location,
            'address_verified' => $location->address_verified,
            'address_verification_status' => $location->address_verification_status,
        ], 'Address verification refreshed.');
    }
}
