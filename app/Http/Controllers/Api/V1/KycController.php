<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Kyc\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function __construct(
        private KycService $kyc,
    ) {}

    public function verifyNin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nin' => ['required', 'digits:11'],
        ]);

        $dto = $this->kyc->verifyNin($request->user(), $data['nin']);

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
        ]);

        $kyc = $this->kyc->saveNinStub($request->user(), $data['nin']);

        return response()->success([
            'kyc' => [
                'nin' => $kyc->nin,
                'nin_status' => $kyc->nin_status,
                'nin_verified' => $kyc->nin_verified,
            ],
        ], 'NIN saved.');
    }

    public function status(Request $request): JsonResponse
    {
        return response()->success($this->kyc->status($request->user()));
    }

    public function uploadAltId(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'alt_id_type' => ['required', 'in:bvn,drivers_licence,voters_card,passport'],
            'alt_id_number' => ['required', 'string', 'max:50'],
        ]);

        $kyc = $this->kyc->uploadAltId($request->user(), $request->file('file'), [
            'alt_id_type' => $data['alt_id_type'],
            'alt_id_number' => $data['alt_id_number'],
        ]);

        return response()->success(['kyc' => $kyc->only(['alt_id_type', 'alt_id_number', 'alt_id_photo', 'alt_id_verified'])], 'Uploaded.');
    }

    public function uploadFacePhoto(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $kyc = $this->kyc->uploadFacePhoto($request->user(), $request->file('file'));

        return response()->success(['face_photo' => $kyc->face_photo], 'Uploaded.');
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

        return response()->success([
            'user_location' => $location,
            'address_verified' => $location->address_verified,
            'address_verification_status' => $location->address_verification_status,
        ], 'Address verification refreshed.');
    }
}
