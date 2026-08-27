<?php

use App\Http\Controllers\Api\V1\AppMarketingController;
use App\Http\Controllers\Api\V1\AppVersionController;
use App\Http\Controllers\Api\V1\AccountDeletionController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanAvailabilityController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanBankAccountController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanCertificationController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanGuarantorController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanEarningsController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanGrowthController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanCashLimitController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanRecurringPlanController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanWalletActivityController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanProfileController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanReviewController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanServicesController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanToolController;
use App\Http\Controllers\Api\V1\Artisan\PublicArtisanController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\TrustedDeviceController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanJobCancelController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanJobController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanPayoutController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanPortfolioPhotoController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanStrikeController;
use App\Http\Controllers\Api\V1\JobCancelQuoteController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\JobPaymentController;
use App\Http\Controllers\Api\V1\PaystackWebhookController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\JobDisputeController;
use App\Http\Controllers\Api\V1\JobSosController;
use App\Http\Controllers\Api\V1\KycController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\PreBookingInquiryController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PushTokenController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\ConversationMessageController;
use App\Http\Controllers\Api\V1\Guest\GuestArtisanController;
use App\Http\Controllers\Api\V1\RecurringPlanController;
use App\Http\Controllers\Api\V1\ServiceCategoryController;
use App\Http\Controllers\Api\V1\SupportSuggestionController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\ArtisanFavouriteController;
use App\Http\Controllers\Api\V1\BunnyStreamWebhookController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseArtisanClipsController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseExploreController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseFeedController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseFavouritesFeedController;
use App\Http\Controllers\Api\V1\Showcase\ShowcasePortfolioVideosController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseReactionController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseVideoController;
use App\Http\Controllers\Api\V1\Showcase\ShowcaseViewController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\VideoUploadController;
use App\Http\Controllers\Api\V1\Artisan\ArtisanShowcaseController;
use App\Http\Controllers\Api\V1\UserLocationController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WalletTopUpController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LogUserApiActivity;
use App\Http\Middleware\TouchUserLastSeen;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('webhooks/paystack', PaystackWebhookController::class)->middleware('throttle:payments');
    Route::post('webhooks/bunny/stream', BunnyStreamWebhookController::class)->middleware('throttle:payments');

    // Auth (unauthenticated)
    Route::prefix('auth')->group(function (): void {
        Route::post('request-otp', [AuthController::class, 'requestOtp'])->middleware('throttle:otp');
        Route::post('verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp_verify');
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth');
        Route::post('verify-login-otp', [AuthController::class, 'verifyLoginOtp'])->middleware('throttle:otp_verify');
        Route::post('resend-login-otp', [AuthController::class, 'resendLoginOtp'])->middleware('throttle:otp');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:otp');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth');
        Route::post('pin/forgot', [AuthController::class, 'forgotPin'])->middleware('throttle:otp');
        Route::post('pin/reset', [AuthController::class, 'resetPin'])->middleware('throttle:auth');

        Route::middleware(['auth:sanctum', EnsureUserIsActive::class, TouchUserLastSeen::class, LogUserApiActivity::class])->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::post('pin', [AuthController::class, 'setPin']);
            Route::put('pin', [AuthController::class, 'changePin'])->middleware('throttle:unlock');
            Route::post('unlock', [AuthController::class, 'unlock'])->middleware('throttle:unlock');
            Route::patch('pin-preferences', [AuthController::class, 'patchPinPreferences']);
            Route::get('trusted-devices', [TrustedDeviceController::class, 'index']);
            Route::delete('trusted-devices/{trustedDevice}', [TrustedDeviceController::class, 'destroy']);
            Route::post('trusted-devices/revoke-others', [TrustedDeviceController::class, 'revokeOthers']);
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
        Route::get('app/marketing', AppMarketingController::class);
        Route::get('app/version', AppVersionController::class);

        Route::prefix('public')->group(function (): void {
            Route::get('artisans', [GuestArtisanController::class, 'index']);
            Route::get('artisans/{identifier}', [GuestArtisanController::class, 'show'])->where('identifier', '[a-zA-Z0-9_-]+');
            Route::get('artisans/{identifier}/reviews', [GuestArtisanController::class, 'reviews'])->where('identifier', '[a-zA-Z0-9_-]+');
            Route::get('artisans/{username}/portfolio-videos', ShowcasePortfolioVideosController::class)
                ->where('username', '[a-zA-Z0-9_-]+');

            Route::prefix('showcase')->group(function (): void {
                Route::get('feed', ShowcaseFeedController::class);
                Route::get('explore', ShowcaseExploreController::class);
                Route::get('artisans/{username}', ShowcaseArtisanClipsController::class)->where('username', '[a-zA-Z0-9_-]+');
                Route::get('{uuid}', [ShowcaseVideoController::class, 'show']);
            });
        });
    });

    // Authenticated API
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class, TouchUserLastSeen::class, LogUserApiActivity::class])->group(function (): void {
        // Artisan discovery (signed-in customers; viewer never sees own artisan row)
        Route::middleware('throttle:artisan_browse')->group(function (): void {
            Route::get('artisans', [PublicArtisanController::class, 'index']);
            Route::get('artisans/{identifier}', [PublicArtisanController::class, 'show'])->where('identifier', '[a-zA-Z0-9_-]+');
            Route::get('artisans/{identifier}/reviews', [PublicArtisanController::class, 'reviews'])->where('identifier', '[a-zA-Z0-9_-]+');
            Route::get('artisans/{username}/portfolio-videos', ShowcasePortfolioVideosController::class)
                ->where('username', '[a-zA-Z0-9_-]+');
        });

        Route::get('artisans/{id}/favourite', [ArtisanFavouriteController::class, 'show'])->whereNumber('id');
        Route::post('artisans/{id}/favourite', [ArtisanFavouriteController::class, 'store'])->whereNumber('id');
        Route::delete('artisans/{id}/favourite', [ArtisanFavouriteController::class, 'destroy'])->whereNumber('id');

        Route::prefix('showcase')->middleware('throttle:artisan_browse')->group(function (): void {
            Route::get('feed', ShowcaseFeedController::class);
            Route::get('favourites', ShowcaseFavouritesFeedController::class);
            Route::get('explore', ShowcaseExploreController::class);
            Route::get('artisans/{username}', ShowcaseArtisanClipsController::class)->where('username', '[a-zA-Z0-9_-]+');
            Route::get('{uuid}', [ShowcaseVideoController::class, 'show']);
            Route::post('{uuid}/view', [ShowcaseViewController::class, 'store']);
            Route::post('{uuid}/reactions', [ShowcaseReactionController::class, 'store'])->middleware('throttle:30,1');
            Route::delete('{uuid}/reactions/{type}', [ShowcaseReactionController::class, 'destroy'])
                ->where('type', 'like|fire')
                ->middleware('throttle:30,1');
        });

        Route::get('profile', [ProfileController::class, 'show']);
        Route::get('profile/username/check', [ProfileController::class, 'checkUsernameAvailability']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:unlock');
        Route::post('profile/email/request-verification', [ProfileController::class, 'requestEmailVerification'])->middleware('throttle:otp');
        Route::post('profile/email/verify', [ProfileController::class, 'verifyEmailOtp'])->middleware('throttle:otp_verify');
        Route::post('profile/avatar', [ProfileController::class, 'uploadAvatar']);
        Route::post('profile/switch-role', [ProfileController::class, 'switchRole']);
        Route::post('profile/become-artisan', [ProfileController::class, 'becomeArtisan']);
        Route::post('profile/code-of-conduct', [ProfileController::class, 'acknowledgeCodeOfConduct'])
            ->middleware('throttle:30,1');

        Route::get('account/deletion-reasons', [AccountDeletionController::class, 'reasons']);
        Route::get('account/deletion-request', [AccountDeletionController::class, 'status']);
        Route::post('account/deletion-request', [AccountDeletionController::class, 'store'])
            ->middleware('throttle:account_deletion');
        Route::post('account/deletion-request/cancel', [AccountDeletionController::class, 'cancel'])
            ->middleware('throttle:account_deletion');

        Route::get('plans', [PlanController::class, 'index']);
        Route::post('plans', [PlanController::class, 'store']);
        Route::patch('plans/{id}', [PlanController::class, 'update']);
        Route::delete('plans/{id}', [PlanController::class, 'destroy']);
        Route::post('plans/{id}/complete', [PlanController::class, 'complete']);

        Route::get('recurring-plans/preview-dates', [RecurringPlanController::class, 'previewDates']);
        Route::get('recurring-plans', [RecurringPlanController::class, 'index']);
        Route::post('recurring-plans', [RecurringPlanController::class, 'store']);
        Route::get('recurring-plans/{uuid}', [RecurringPlanController::class, 'show']);
        Route::patch('recurring-plans/{uuid}', [RecurringPlanController::class, 'update']);
        Route::post('recurring-plans/{uuid}/pause', [RecurringPlanController::class, 'pause']);
        Route::post('recurring-plans/{uuid}/resume', [RecurringPlanController::class, 'resume']);
        Route::post('recurring-plans/{uuid}/cancel', [RecurringPlanController::class, 'cancel']);
        Route::post('recurring-plans/{uuid}/continue-with-replacement', [RecurringPlanController::class, 'continueWithReplacement']);
        Route::post('recurring-plans/{uuid}/redispatch', [RecurringPlanController::class, 'redispatch']);
        Route::get('recurring-plans/{uuid}/occurrences', [RecurringPlanController::class, 'occurrences']);
        Route::post('recurring-occurrences/{id}/confirm', [RecurringPlanController::class, 'confirmOccurrence'])->whereNumber('id');
        Route::post('recurring-occurrences/{id}/confirm-complete', [RecurringPlanController::class, 'confirmCompleteOccurrence'])->whereNumber('id');
        Route::post('recurring-occurrences/{id}/report-not-satisfied', [RecurringPlanController::class, 'reportNotSatisfiedOccurrence'])->whereNumber('id');
        Route::post('recurring-occurrences/{id}/break', [RecurringPlanController::class, 'breakOccurrence'])->whereNumber('id');
        Route::post('recurring-occurrences/{id}/skip', [RecurringPlanController::class, 'skipOccurrence'])->whereNumber('id');

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read', [NotificationController::class, 'markRead']);

        Route::post('push-tokens', [PushTokenController::class, 'store'])->middleware('throttle:push_tokens');
        Route::delete('push-tokens', [PushTokenController::class, 'destroy'])->middleware('throttle:push_tokens');

        // Wallet
        Route::get('wallet', [WalletController::class, 'show']);
        Route::get('wallet/transactions', [WalletController::class, 'transactions']);
        Route::post('wallet/top-up/initialize', [WalletTopUpController::class, 'initialize'])
            ->middleware(['pin.money', 'throttle:payments']);
        Route::post('wallet/top-up/reconcile-pending', [WalletTopUpController::class, 'reconcilePending'])
            ->middleware('throttle:payments');
        Route::get('wallet/top-up/{reference}', [WalletTopUpController::class, 'status']);
        Route::post('wallet/top-up/{reference}/verify', [WalletTopUpController::class, 'verify'])
            ->middleware('throttle:payments');

        Route::get('payment-methods', [PaymentMethodController::class, 'index']);
        Route::post('payment-methods/initialize', [PaymentMethodController::class, 'initialize'])
            ->middleware(['pin.money', 'throttle:payments']);
        Route::post('payment-methods/{reference}/verify', [PaymentMethodController::class, 'verify'])
            ->middleware('throttle:payments');
        Route::delete('payment-methods/{uuid}', [PaymentMethodController::class, 'destroy'])
            ->middleware('throttle:payments');

        // Conversations and messaging
        Route::get('conversations', [ConversationController::class, 'index']);
        Route::get('conversations/unread-total', [ConversationController::class, 'unreadTotal']);
        Route::get('conversations/{uuid}', [ConversationController::class, 'show']);
        Route::get('conversations/{uuid}/messages', [ConversationMessageController::class, 'index']);
        Route::post('conversations/{uuid}/messages', [ConversationMessageController::class, 'store'])
            ->middleware('throttle:chat_send');
        Route::post('conversations/{uuid}/read', [ConversationMessageController::class, 'markRead']);

        // Pre-booking inquiries (capped Q&A before booking)
        Route::get('pre-booking-inquiries', [PreBookingInquiryController::class, 'index']);
        Route::post('pre-booking-inquiries', [PreBookingInquiryController::class, 'store'])
            ->middleware('throttle:chat_send');
        Route::get('pre-booking-inquiries/{uuid}', [PreBookingInquiryController::class, 'show']);
        Route::get('pre-booking-inquiries/{uuid}/messages', [PreBookingInquiryController::class, 'messages']);
        Route::post('pre-booking-inquiries/{uuid}/messages', [PreBookingInquiryController::class, 'sendMessage'])
            ->middleware('throttle:chat_send');
        Route::post('pre-booking-inquiries/{uuid}/read', [PreBookingInquiryController::class, 'markRead']);
        Route::post('pre-booking-inquiries/{uuid}/convert', [PreBookingInquiryController::class, 'convert']);
        Route::post('pre-booking-inquiries/{uuid}/close', [PreBookingInquiryController::class, 'close']);

        // Media uploads
        Route::get('uploads/config', [UploadController::class, 'config'])->middleware('throttle:upload_config');
        Route::post('uploads/confirm', [UploadController::class, 'confirm'])->middleware('throttle:upload_confirm');
        Route::get('uploads/video/config', [VideoUploadController::class, 'config'])->middleware('throttle:upload_config');
        Route::post('uploads/video/confirm', [VideoUploadController::class, 'confirm'])->middleware('throttle:upload_confirm');
        Route::delete('uploads/video/{uuid}', [VideoUploadController::class, 'destroy'])->middleware('throttle:upload_confirm');
        Route::delete('media/{uuid}', [UploadController::class, 'destroyMedia']);

        Route::prefix('support')->group(function (): void {
            Route::get('tickets', [SupportTicketController::class, 'index']);
            Route::post('tickets', [SupportTicketController::class, 'store']);
            Route::get('tickets/{uuid}', [SupportTicketController::class, 'show']);
            Route::get('suggestions', [SupportSuggestionController::class, 'index']);
            Route::post('suggestions', [SupportSuggestionController::class, 'store']);
            Route::get('suggestions/{uuid}', [SupportSuggestionController::class, 'show']);
        });

        Route::prefix('jobs')->group(function (): void {
            Route::get('/', [JobController::class, 'index']);
            Route::post('/', [JobController::class, 'store']);
            Route::get('{uuid}', [JobController::class, 'show']);
            Route::patch('{uuid}', [JobController::class, 'update']);
            Route::post('{uuid}/publish', [JobController::class, 'publish'])->middleware('throttle:publish_job');
            Route::post('{uuid}/select-artisan', [JobController::class, 'selectArtisan']);
            Route::post('{uuid}/handshake/propose', [JobController::class, 'proposeHandshake']);
            Route::post('{uuid}/handshake/accept-offer', [JobController::class, 'acceptDispatchOffer']);
            Route::post('{uuid}/handshake/dismiss', [JobController::class, 'dismissDispatchHandshake']);
            Route::post('{uuid}/find-another-artisan', [JobController::class, 'findAnotherArtisan']);
            Route::post('{uuid}/cancel', [JobController::class, 'cancel']);
            Route::get('{uuid}/cancel/quote', [JobCancelQuoteController::class, 'quote']);
            Route::get('{uuid}/refund', [JobCancelQuoteController::class, 'refundStatus']);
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
            Route::post('{uuid}/copy-media-from/{sourceUuid}', [JobController::class, 'copyMediaFrom']);
            Route::delete('{uuid}/media/{mediaId}', [JobController::class, 'destroyMedia']);
            Route::post('{uuid}/review', [JobController::class, 'storeReview']);
            Route::patch('{uuid}/review', [JobController::class, 'updateReview']);
            Route::get('{uuid}/conversation', [ConversationController::class, 'forJob']);
            Route::get('{uuid}/disputes', [JobDisputeController::class, 'index']);
            Route::post('{uuid}/disputes', [JobDisputeController::class, 'store']);
            Route::get('{uuid}/payment-quote', [JobPaymentController::class, 'quote']);
            Route::post('{uuid}/escrow/hold', [JobPaymentController::class, 'hold'])
                ->middleware(['pin.money', 'throttle:payments']);
            Route::post('{uuid}/payment/capture', [JobPaymentController::class, 'capture'])
                ->middleware(['pin.money', 'throttle:payments']);
            Route::post('{uuid}/payment/retry', [JobPaymentController::class, 'retry'])
                ->middleware(['pin.money', 'throttle:payments']);
            Route::get('{uuid}/receipt', [JobPaymentController::class, 'receipt']);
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
            Route::patch('certifications/{id}', [ArtisanCertificationController::class, 'update']);
            Route::delete('certifications/{id}', [ArtisanCertificationController::class, 'destroy']);
            Route::post('certifications/{id}/toggle-visibility', [ArtisanCertificationController::class, 'toggleVisibility']);

            Route::get('guarantors', [ArtisanGuarantorController::class, 'index']);
            Route::post('guarantors', [ArtisanGuarantorController::class, 'store'])->middleware('throttle:20,1');
            Route::get('guarantors/{uuid}', [ArtisanGuarantorController::class, 'show']);
            Route::patch('guarantors/{uuid}', [ArtisanGuarantorController::class, 'update']);
            Route::delete('guarantors/{uuid}', [ArtisanGuarantorController::class, 'destroy']);
            Route::post('guarantors/{uuid}/replace', [ArtisanGuarantorController::class, 'replace'])->middleware('throttle:20,1');
            Route::post('guarantors/{uuid}/resend', [ArtisanGuarantorController::class, 'resend'])->middleware('throttle:5,1');

            Route::get('portfolio/photos', [ArtisanPortfolioPhotoController::class, 'index']);
            Route::post('portfolio/photos', [ArtisanPortfolioPhotoController::class, 'store']);
            Route::delete('portfolio/photos/{id}', [ArtisanPortfolioPhotoController::class, 'destroy']);
            Route::put('portfolio/photos/{id}/caption', [ArtisanPortfolioPhotoController::class, 'caption']);

            Route::get('showcase', [ArtisanShowcaseController::class, 'index']);
            Route::get('showcase/status', [ArtisanShowcaseController::class, 'status']);
            Route::get('showcase/explore', [ArtisanShowcaseController::class, 'explore']);
            Route::post('showcase', [ArtisanShowcaseController::class, 'store'])->middleware('throttle:upload_confirm');
            Route::delete('showcase/{uuid}', [ArtisanShowcaseController::class, 'destroy']);

            Route::get('availability', [ArtisanAvailabilityController::class, 'show']);
            Route::put('availability', [ArtisanAvailabilityController::class, 'update']);

            Route::get('bank-account', [ArtisanBankAccountController::class, 'show']);
            Route::post('bank-account', [ArtisanBankAccountController::class, 'legacyStore']);
            Route::put('bank-account', [ArtisanBankAccountController::class, 'legacyUpdate']);
            Route::get('bank-accounts', [ArtisanBankAccountController::class, 'index']);
            Route::post('bank-accounts/resolve', [ArtisanBankAccountController::class, 'resolve']);
            Route::post('bank-accounts', [ArtisanBankAccountController::class, 'store']);
            Route::put('bank-accounts/{id}', [ArtisanBankAccountController::class, 'update'])->whereNumber('id');
            Route::delete('bank-accounts/{id}', [ArtisanBankAccountController::class, 'destroy'])->whereNumber('id');
            Route::post('bank-accounts/{id}/set-default', [ArtisanBankAccountController::class, 'setDefault'])->whereNumber('id');

            Route::get('wallet/activity', [ArtisanWalletActivityController::class, 'index']);
            Route::get('wallet/activity/recent', [ArtisanWalletActivityController::class, 'recent']);

            Route::post('payout/request', [ArtisanPayoutController::class, 'request'])
                ->middleware(['pin.money', 'throttle:payments']);
            Route::get('payout/requests', [ArtisanPayoutController::class, 'index']);
            Route::get('payout/requests/{uuid}', [ArtisanPayoutController::class, 'show']);
            Route::post('payout/requests/{uuid}/retry', [ArtisanPayoutController::class, 'retry'])
                ->middleware(['pin.money', 'throttle:payments']);

            Route::get('earnings/summary', [ArtisanEarningsController::class, 'summary']);
            Route::get('earnings/recent', [ArtisanEarningsController::class, 'recent']);
            Route::get('earnings/history', [ArtisanEarningsController::class, 'history']);
            Route::get('earnings/{id}', [ArtisanEarningsController::class, 'show'])->whereNumber('id');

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

            Route::get('strikes', [ArtisanStrikeController::class, 'index']);
            Route::get('cash-limit', [ArtisanCashLimitController::class, 'show']);
            Route::post('cash-limit/settle', [ArtisanCashLimitController::class, 'settle']);
            Route::get('recurring-plans', [ArtisanRecurringPlanController::class, 'index']);
            Route::get('recurring-plans/{uuid}', [ArtisanRecurringPlanController::class, 'show']);
            Route::post('recurring-plans/{uuid}/accept', [ArtisanRecurringPlanController::class, 'accept']);
            Route::post('recurring-plans/{uuid}/decline', [ArtisanRecurringPlanController::class, 'decline']);
            Route::post('recurring-plans/{uuid}/stop', [ArtisanRecurringPlanController::class, 'stop']);
            Route::get('recurring-plans/{uuid}/occurrences', [ArtisanRecurringPlanController::class, 'occurrences']);
            Route::post('recurring-plans/{uuid}/pause', [ArtisanRecurringPlanController::class, 'pause']);
            Route::post('recurring-plans/{uuid}/resume', [ArtisanRecurringPlanController::class, 'resume']);
            Route::post('recurring-occurrences/{id}/mark-unavailable', [ArtisanRecurringPlanController::class, 'markOccurrenceUnavailable'])->whereNumber('id');
            Route::post('recurring-occurrences/{id}/mark-complete', [ArtisanRecurringPlanController::class, 'markOccurrenceComplete'])->whereNumber('id');
            Route::post('recurring-occurrences/{id}/mark-not-complete', [ArtisanRecurringPlanController::class, 'markOccurrenceNotComplete'])->whereNumber('id');
            Route::get('jobs/active', [ArtisanJobController::class, 'active']);
            Route::get('job-offers', [ArtisanJobController::class, 'offers']);
            Route::get('jobs/past', [ArtisanJobController::class, 'past']);
            Route::get('jobs/{uuid}', [ArtisanJobController::class, 'show']);
            Route::get('jobs/{uuid}/conversation', [ConversationController::class, 'forJob']);

            Route::post('jobs/{uuid}/cancel', [ArtisanJobCancelController::class, 'cancel']);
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
