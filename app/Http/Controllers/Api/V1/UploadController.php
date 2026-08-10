<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DirectUploadContext;
use App\Http\Controllers\Controller;
use App\Models\ArtisanCertification;
use App\Models\ArtisanPortfolioPhoto;
use App\Models\ArtisanService;
use App\Models\JobMedia;
use App\Models\Media;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Media\CloudinaryAssetDestroyService;
use App\Services\Media\DirectUploadConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UploadController extends Controller
{
    public function __construct(
        private DirectUploadConfirmationService $directUploads,
        private CloudinaryAssetDestroyService $destroyer,
    ) {}

    public function config(Request $request): JsonResponse
    {
        $data = $request->validate([
            'context' => ['required', 'string', Rule::in(DirectUploadContext::strings())],
        ]);

        $enum = DirectUploadContext::from($data['context']);
        $preset = $this->directUploads->presetForContext($enum);

        if ($preset === null) {
            $envKey = $this->directUploads->presetEnvKeyFor($enum);

            return response()->json([
                'message' => 'Upload preset is not configured for this context.',
                'preset_env_key' => $envKey,
                'hint' => sprintf(
                    'Set %s to the unsigned Cloudinary upload preset name for context %s, then run php artisan config:clear.',
                    $envKey,
                    $enum->value
                ),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->success($this->directUploads->configPayloadFor($enum));
    }

    public function confirm(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $idempotencyKey = $request->header('Idempotency-Key');

        /** @phpstan-ignore argument.type */
        $payload = $this->directUploads->confirm($user, $request->all(), $idempotencyKey);

        return response()->success($payload, 'Upload confirmed.');
    }

    public function destroyMedia(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($uuid === '' || ! preg_match('#^[0-9a-f\-]{36}$#i', $uuid)) {
            return response()->json(['message' => 'Invalid media id.'], 404);
        }

        $media = Media::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless($media->uploaded_by === $user->id, 403);

        $media->loadMissing(['subject']);
        $subject = $media->subject;

        /** @phpstan-ignore match.unhandled */
        match ($media->context) {
            DirectUploadContext::ArtisanPortfolio->value => $this->assertPortfolioSubjectOwned($subject, $user),
            DirectUploadContext::ArtisanCertification->value => $this->assertCertificationSubjectOwned($subject, $user),
            DirectUploadContext::ArtisanServiceImage->value => $this->assertServiceSubjectOwned($subject, $user),
            DirectUploadContext::SupportTicketAttachment->value => $this->assertSupportTicketAttachmentOwned($subject, $user),
            DirectUploadContext::JobMedia->value => $this->assertJobMediaSubjectOwned($subject, $user),
            default => null,
        };

        if ($subject instanceof ArtisanService && $subject->image_url === $media->secure_url) {
            $subject->forceFill(['image_url' => null])->save();
        }

        if ($media->context === DirectUploadContext::ProfileAvatar->value
            && (string) $user->avatar === (string) $media->secure_url) {
            $user->forceFill(['avatar' => null])->save();
        }

        if ($media->context === DirectUploadContext::ArtisanBrandPhoto->value) {
            $profile = $user->artisanProfile;
            if ($profile && (string) $profile->brand_photo_url === (string) $media->secure_url) {
                $profile->forceFill([
                    'brand_photo_url' => null,
                    'avatar_display_preference' => 'live',
                ])->save();
            }
        }

        $this->destroyer->destroyMediaRecord($media);

        if ($subject instanceof ArtisanPortfolioPhoto) {
            $subject->delete();
        } elseif ($subject instanceof ArtisanCertification) {
            $subject->delete();
        } elseif ($subject instanceof JobMedia) {
            $subject->delete();
        }

        return response()->success(null, 'Media removed.');
    }

    /** @throws HttpException|NotFoundHttpException */
    private function assertPortfolioSubjectOwned(mixed $subject, User $user): void
    {
        if (! ($subject instanceof ArtisanPortfolioPhoto)) {
            abort(422, 'This media reference is incompatible with portfolio uploads.');
        }
        abort_if($subject->artisanProfile?->user_id !== $user->id, 403);
    }

    /** @throws HttpException|NotFoundHttpException */
    private function assertCertificationSubjectOwned(mixed $subject, User $user): void
    {
        if (! ($subject instanceof ArtisanCertification)) {
            abort(422, 'This media reference is incompatible with certifications.');
        }
        abort_if($subject->artisanProfile?->user_id !== $user->id, 403);
    }

    /** @throws HttpException|NotFoundHttpException */
    private function assertServiceSubjectOwned(mixed $subject, User $user): void
    {
        if (! ($subject instanceof ArtisanService)) {
            abort(422, 'This media reference is incompatible with artisan service imagery.');
        }
        abort_if($subject->artisanProfile?->user_id !== $user->id, 403);
    }

    /** @throws HttpException|NotFoundHttpException */
    private function assertSupportTicketAttachmentOwned(mixed $subject, User $user): void
    {
        if (! ($subject instanceof SupportTicket)) {
            abort(422, 'This media reference is incompatible with support ticket attachments.');
        }
        abort_if($subject->user_id !== $user->id, 403);
    }

    /** @throws HttpException|NotFoundHttpException */
    private function assertJobMediaSubjectOwned(mixed $subject, User $user): void
    {
        if (! ($subject instanceof JobMedia)) {
            abort(422, 'This media reference is incompatible with job uploads.');
        }
        $subject->loadMissing('job');
        $job = $subject->job;
        abort_if(! $job || (int) $job->customer_id !== (int) $user->id, 403);
    }
}
