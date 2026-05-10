<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ArtisanVerificationDecisionAction;
use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Admin\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminVerificationApiController extends Controller
{
    public function __construct(
        private VerificationService $verification,
    ) {}

    public function queue(Request $request): JsonResponse
    {
        $bucket = strtolower((string) $request->query('bucket', 'submitted'));
        if (! in_array($bucket, ['incomplete', 'submitted', 'verified'], true)) {
            $bucket = 'submitted';
        }
        $perPage = min(max((int) $request->query('per_page', 25), 5), 100);

        $paginator = $this->verification->verificationQueueBucket($bucket, $perPage);

        return response()->success($paginator);
    }

    public function detail(int $id): JsonResponse
    {
        $profile = ArtisanProfile::query()
            ->with(['user.kyc', 'preferredCatalogService', 'services.service', 'certifications'])
            ->whereKey($id)
            ->first();

        if (! $profile) {
            return response()->notFound('Profile not found.');
        }

        return response()->success($profile);
    }

    /** POST /admin/artisans/{id}/verification/decision */
    public function decision(Request $request, int $id): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_if(! $actor instanceof User || ! $actor->isAdmin(), 403);

        $profile = ArtisanProfile::query()->whereKey($id)->firstOrFail();

        $data = $request->validate([
            'action' => ['required', Rule::enum(ArtisanVerificationDecisionAction::class)],
            'notes' => ['nullable', 'string', 'max:10000'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'checklist' => ['nullable', 'array'],
        ]);

        $action = $data['action'];

        $fresh = match ($action) {
            ArtisanVerificationDecisionAction::Approve => $this->verification->recordDecision(
                $profile,
                $actor,
                $action,
                $data['notes'] ?? null,
            ),
            ArtisanVerificationDecisionAction::Reject => $this->verification->recordDecision(
                $profile,
                $actor,
                $action,
                $data['notes'] ?? null,
                $data['reason'] ?? $data['notes'] ?? '',
            ),
            ArtisanVerificationDecisionAction::RequestChanges => $this->verification->recordDecision(
                $profile,
                $actor,
                $action,
                $data['notes'] ?? null,
                $data['reason'] ?? $data['notes'] ?? '',
            ),
        };

        return response()->success($fresh, 'Decision recorded.');
    }
}
