<?php

use App\Http\Controllers\Api\V1\Admin\AdminDispatchApiController;
use App\Http\Controllers\Api\V1\Admin\AdminDisputeController;
use App\Http\Controllers\Api\V1\Admin\AdminMarketplaceCoverageController;
use App\Http\Controllers\Api\V1\Admin\AdminSupportSuggestionController;
use App\Http\Controllers\Api\V1\Admin\AdminSupportTicketController;
use App\Http\Controllers\Api\V1\Admin\AdminToolController;
use App\Http\Controllers\Api\V1\Admin\AdminVerificationApiController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanAvailabilityController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanBankAccountController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanCertificationController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanEarningsController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanGrowthController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanJobController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanPortfolioPhotoController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanProfileController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanReviewController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanServicesController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanToolController;
use App\Http\Controllers\Api\V1\Artisan\PublicArtisanController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\JobDisputeController;
use App\Http\Controllers\Api\V1\JobSosController;
use App\Http\Controllers\Api\V1\KycController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PushTokenController;
use App\Http\Controllers\Api\V1\ServiceCategoryController;
use App\Http\Controllers\Api\V1\SupportSuggestionController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UserLocationController;
use App\Http\Middleware\LogUserApiActivity;
use App\Http\Middleware\TouchUserLastSeen;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Auth (unauthenticated)
    Route::prefix('auth')->group(function (): void {
        Route::post('request-otp', [AuthController::class, 'requestOtp'])->middleware('throttle:otp');
        Route::post('verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp_verify');
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:otp');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth');

        Route::middleware(['auth:sanctum', TouchUserLastSeen::class, LogUserApiActivity::class])->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::post('pin', [AuthController::class, 'setPin']);
            Route::put('pin', [AuthController::class, 'changePin'])->middleware('throttle:unlock');
            Route::post('unlock', [AuthController::class, 'unlock'])->middleware('throttle:unlock');
            Route::patch('pin-preferences', [AuthController::class, 'patchPinPreferences']);
        });
    });

    // Catalog / location lookups (no auth)
    Route::middleware('throttle:public_lookups')->group(function (): void {
        Route::prefix('locations')->group(function (): void {
            Route::get('countries', [LocationController::class, 'countries']);
            Route::get('states', [LocationController::class, 'states']);
            Route::get('lgas', [LocationController::class, 'lgas']);
        });

        Route::get('services', [ServiceCategoryController::class, 'index']);
        Route::get('service-categories', [ServiceCategoryController::class, 'index']);
    });

    // Authenticated API
    Route::middleware(['auth:sanctum', TouchUserLastSeen::class, LogUserApiActivity::class])->group(function (): void {
        // Artisan discovery (signed-in customers; viewer never sees own artisan row)
        Route::middleware('throttle:artisan_browse')->group(function (): void {
            Route::get('artisans', [PublicArtisanController::class, 'index']);
            Route::get('artisans/{id}', [PublicArtisanController::class, 'show'])->whereNumber('id');
            Route::get('artisans/{id}/reviews', [PublicArtisanController::class, 'reviews'])->whereNumber('id');
        });

        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:unlock');
        Route::post('profile/avatar', [ProfileController::class, 'uploadAvatar']);
        Route::post('profile/switch-role', [ProfileController::class, 'switchRole']);
        Route::post('profile/become-artisan', [ProfileController::class, 'becomeArtisan']);
        Route::post('profile/code-of-conduct', [ProfileController::class, 'acknowledgeCodeOfConduct'])
            ->middleware('throttle:30,1');

        Route::get('plans', [PlanController::class, 'index']);
        Route::post('plans', [PlanController::class, 'store']);
        Route::patch('plans/{id}', [PlanController::class, 'update']);
        Route::delete('plans/{id}', [PlanController::class, 'destroy']);
        Route::post('plans/{id}/complete', [PlanController::class, 'complete']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read', [NotificationController::class, 'markRead']);

        Route::post('push-tokens', [PushTokenController::class, 'store'])->middleware('throttle:push_tokens');
        Route::delete('push-tokens', [PushTokenController::class, 'destroy'])->middleware('throttle:push_tokens');

        Route::get('uploads/config', [UploadController::class, 'config'])->middleware('throttle:upload_config');
        Route::post('uploads/confirm', [UploadController::class, 'confirm'])->middleware('throttle:upload_confirm');
        Route::delete('media/{uuid}', [UploadController::class, 'destroyMedia']);

        Route::prefix('support')->group(function (): void {
            Route::get('tickets', [SupportTicketController::class, 'index']);
            Route::post('tickets', [SupportTicketController::class, 'store']);
            Route::get('tickets/{uuid}', [SupportTicketController::class, 'show']);
            Route::get('suggestions', [SupportSuggestionController::class, 'index']);
            Route::post('suggestions', [SupportSuggestionController::class, 'store']);
            Route::get('suggestions/{uuid}', [SupportSuggestionController::class, 'show']);
        });

        Route::middleware('admin')->prefix('admin/support')->group(function (): void {
            Route::get('tickets', [AdminSupportTicketController::class, 'index']);
            Route::patch('tickets/{uuid}', [AdminSupportTicketController::class, 'update']);
            Route::get('suggestions', [AdminSupportSuggestionController::class, 'index']);
            Route::patch('suggestions/{uuid}', [AdminSupportSuggestionController::class, 'update']);
        });

        Route::middleware('admin')->prefix('admin')->group(function (): void {
            Route::get('disputes', [AdminDisputeController::class, 'index']);
            Route::get('disputes/{uuid}', [AdminDisputeController::class, 'show']);
            Route::patch('disputes/{uuid}', [AdminDisputeController::class, 'update']);
            Route::post('disputes/{uuid}/resolve', [AdminDisputeController::class, 'resolve']);
            Route::post('disputes/{uuid}/notes', [AdminDisputeController::class, 'storeNote']);

            Route::get('verification/queue', [AdminVerificationApiController::class, 'queue']);
            Route::get('artisans/{id}/verification-detail', [AdminVerificationApiController::class, 'detail'])->whereNumber('id');
            Route::post('artisans/{id}/verification/decision', [AdminVerificationApiController::class, 'decision'])->whereNumber('id');

            Route::get('marketplace/coverage', [AdminMarketplaceCoverageController::class, 'show']);
            Route::patch('marketplace/coverage', [AdminMarketplaceCoverageController::class, 'update']);

            Route::get('tools', [AdminToolController::class, 'index']);
            Route::post('tools', [AdminToolController::class, 'store']);
            Route::patch('tools/{tool}', [AdminToolController::class, 'update']);
            Route::get('catalog/services/{service}/tools', [AdminToolController::class, 'toolsForService'])->whereNumber('service');
            Route::post('catalog/services/{service}/tools/sync', [AdminToolController::class, 'syncService'])->whereNumber('service');

            Route::get('dispatch/queue', [AdminDispatchApiController::class, 'queue']);
            Route::get('dispatch/candidates', [AdminDispatchApiController::class, 'candidates']);
            Route::patch('jobs/{uuid}/assign', [AdminDispatchApiController::class, 'assign']);
        });

        Route::prefix('jobs')->group(function (): void {
            Route::get('/', [JobController::class, 'index']);
            Route::post('/', [JobController::class, 'store']);
            Route::get('{uuid}', [JobController::class, 'show']);
            Route::patch('{uuid}', [JobController::class, 'update']);
            Route::post('{uuid}/publish', [JobController::class, 'publish'])->middleware('throttle:publish_job');
            Route::post('{uuid}/select-artisan', [JobController::class, 'selectArtisan']);
            Route::post('{uuid}/handshake/propose', [JobController::class, 'proposeHandshake']);
            Route::post('{uuid}/find-another-artisan', [JobController::class, 'findAnotherArtisan']);
            Route::post('{uuid}/cancel', [JobController::class, 'cancel']);
            Route::post('{uuid}/reschedule', [JobController::class, 'reschedule']);
            Route::post('{uuid}/acknowledge-work-started', [JobController::class, 'acknowledgeWorkStarted']);
            Route::post('{uuid}/confirm-complete', [JobController::class, 'confirmComplete']);
            Route::post('{uuid}/sos', [JobSosController::class, 'store'])->middleware('throttle:sos_start');
            Route::post('{uuid}/sos/{alertUuid}/ping', [JobSosController::class, 'ping'])
                ->middleware('throttle:sos_ping')
                ->whereUuid('alertUuid');
            Route::post('{uuid}/sos/{alertUuid}/end', [JobSosController::class, 'end'])
                ->middleware('throttle:sos_ping')
                ->whereUuid('alertUuid');
            Route::post('{uuid}/report-issue', [JobController::class, 'reportIssue']);
            Route::post('{uuid}/media', [JobController::class, 'storeMedia']);
            Route::delete('{uuid}/media/{mediaId}', [JobController::class, 'destroyMedia']);
            Route::post('{uuid}/review', [JobController::class, 'storeReview']);
            Route::get('{uuid}/disputes', [JobDisputeController::class, 'index']);
            Route::post('{uuid}/disputes', [JobDisputeController::class, 'store']);
        });

        Route::prefix('user')->group(function (): void {
            Route::get('locations', [UserLocationController::class, 'index']);
            Route::post('locations', [UserLocationController::class, 'store']);
            Route::put('locations/{id}', [UserLocationController::class, 'update']);
            Route::delete('locations/{id}', [UserLocationController::class, 'destroy']);
            Route::post('locations/{id}/set-default', [UserLocationController::class, 'setDefault']);
            Route::get('addresses', [UserLocationController::class, 'index']);
            Route::post('addresses', [UserLocationController::class, 'store']);
            Route::put('addresses/{id}', [UserLocationController::class, 'update']);
            Route::delete('addresses/{id}', [UserLocationController::class, 'destroy']);
            Route::post('addresses/{id}/set-default', [UserLocationController::class, 'setDefault']);
        });

        Route::prefix('kyc')->group(function (): void {
            Route::post('verify-nin', [KycController::class, 'verifyNin'])->middleware('throttle:nin');
            Route::post('save-nin', [KycController::class, 'saveNin'])->middleware('throttle:nin');
            Route::get('status', [KycController::class, 'status']);
            Route::post('verify-address', [KycController::class, 'verifyAddress'])->middleware('throttle:address_verify');
            Route::post('sync-address-verification', [KycController::class, 'syncAddressVerification'])->middleware('throttle:address_verify');
            Route::post('upload-alt-id', [KycController::class, 'uploadAltId']);
            Route::post('upload-face-photo', [KycController::class, 'uploadFacePhoto']);
        });

        // Artisan
        Route::prefix('artisan')->middleware('artisan')->group(function (): void {
            Route::get('growth', [ArtisanGrowthController::class, 'show'])
                ->middleware('throttle:growth');

            Route::get('profile', [ArtisanProfileController::class, 'show']);
            Route::put('profile', [ArtisanProfileController::class, 'update']);
            Route::post('profile/coverage', [ArtisanProfileController::class, 'coverage']);
            Route::get('profile/readiness', [ArtisanProfileController::class, 'readiness']);
            Route::post('profile/submit-for-review', [ArtisanProfileController::class, 'submitReview']);

            Route::get('profile/completion', [ArtisanProfileController::class, 'completion']);
            Route::post('services/sync', [ArtisanProfileController::class, 'syncServices']);
            Route::post('whatsapp', [ArtisanProfileController::class, 'whatsapp']);
            Route::post('nin/verify', [ArtisanProfileController::class, 'verifyNin'])->middleware('throttle:nin');

            Route::get('certifications', [ArtisanCertificationController::class, 'index']);
            Route::post('certifications', [ArtisanCertificationController::class, 'store']);
            Route::delete('certifications/{id}', [ArtisanCertificationController::class, 'destroy']);
            Route::post('certifications/{id}/toggle-visibility', [ArtisanCertificationController::class, 'toggleVisibility']);

            Route::get('portfolio/photos', [ArtisanPortfolioPhotoController::class, 'index']);
            Route::post('portfolio/photos', [ArtisanPortfolioPhotoController::class, 'store']);
            Route::delete('portfolio/photos/{id}', [ArtisanPortfolioPhotoController::class, 'destroy']);
            Route::put('portfolio/photos/{id}/caption', [ArtisanPortfolioPhotoController::class, 'caption']);

            Route::get('availability', [ArtisanAvailabilityController::class, 'show']);
            Route::put('availability', [ArtisanAvailabilityController::class, 'update']);

            Route::get('bank-account', [ArtisanBankAccountController::class, 'show']);
            Route::post('bank-account', [ArtisanBankAccountController::class, 'store']);
            Route::put('bank-account', [ArtisanBankAccountController::class, 'update']);

            Route::get('earnings/summary', [ArtisanEarningsController::class, 'summary']);
            Route::get('earnings/recent', [ArtisanEarningsController::class, 'recent']);
            Route::get('earnings/history', [ArtisanEarningsController::class, 'history']);

            Route::get('services', [ArtisanServicesController::class, 'index']);
            Route::get('services/vocational-expectations', [ArtisanServicesController::class, 'vocationalExpectations']);
            Route::post('services', [ArtisanServicesController::class, 'store']);
            Route::put('services/{id}', [ArtisanServicesController::class, 'update']);
            Route::delete('services/{id}', [ArtisanServicesController::class, 'destroy']);
            Route::post('services/{id}/pause', [ArtisanServicesController::class, 'pause']);
            Route::post('services/{id}/activate', [ArtisanServicesController::class, 'activate']);
            Route::post('services/preferred', [ArtisanServicesController::class, 'preferred']);

            Route::get('tools/suggestions', [ArtisanToolController::class, 'suggestions']);
            Route::get('tools', [ArtisanToolController::class, 'index']);
            Route::post('tools', [ArtisanToolController::class, 'store']);
            Route::post('tools/bulk-suggested', [ArtisanToolController::class, 'bulkSuggested']);
            Route::patch('tools/{id}', [ArtisanToolController::class, 'update']);
            Route::delete('tools/{id}', [ArtisanToolController::class, 'destroy']);

            Route::get('reviews', [ArtisanReviewController::class, 'index']);
            Route::post('reviews/{id}/reply', [ArtisanReviewController::class, 'reply']);

            Route::get('job-offers', [ArtisanJobController::class, 'offers']);
            Route::get('jobs/active', [ArtisanJobController::class, 'active']);
            Route::get('jobs/past', [ArtisanJobController::class, 'past']);
            Route::get('jobs/{uuid}', [ArtisanJobController::class, 'show']);

            Route::post('jobs/{uuid}/accept', [ArtisanJobController::class, 'accept']);
            Route::post('jobs/{uuid}/decline', [ArtisanJobController::class, 'decline']);
            Route::post('jobs/{uuid}/counter-offer', [ArtisanJobController::class, 'counterOffer']);
            Route::post('jobs/{uuid}/handshake/respond', [ArtisanJobController::class, 'respondHandshake']);
            Route::post('jobs/{uuid}/start', [ArtisanJobController::class, 'start']);
            Route::post('jobs/{uuid}/arrived', [ArtisanJobController::class, 'arrived']);
            Route::post('jobs/{uuid}/complete', [ArtisanJobController::class, 'complete']);
        });
    });
});
