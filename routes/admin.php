<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\Collections\RecurringPlanController;
use App\Http\Controllers\Admin\Admins\AdminAccountController;
use App\Http\Controllers\Admin\Artisans\AdminStrikeController;
use App\Http\Controllers\Admin\Artisans\ArtisanController;
use App\Http\Controllers\Admin\Artisans\CertificationVerificationController;
use App\Http\Controllers\Admin\Artisans\GuarantorVerificationController;
use App\Http\Controllers\Admin\Artisans\VerificationController;
use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\Auth\AdminLoginOtpController;
use App\Http\Controllers\Admin\Auth\AdminLogoutController;
use App\Http\Controllers\Admin\DailyReviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DispatchController;
use App\Http\Controllers\Admin\Disputes\DisputeController;
use App\Http\Controllers\Admin\Jobs\JobController;
use App\Http\Controllers\Admin\Jobs\JobSosAlertController;
use App\Http\Controllers\Admin\JobSosDeskController;
use App\Http\Controllers\Admin\MarketplaceCoverageController;
use App\Http\Controllers\Admin\Payments\AdminRefundController;
use App\Http\Controllers\Admin\Payments\AdminPayoutController;
use App\Http\Controllers\Admin\Payments\AdminWalletController;
use App\Http\Controllers\Admin\Payments\PaymentController;
use App\Http\Controllers\Admin\PreBookings\PreBookingInquiryController as AdminPreBookingInquiryController;
use App\Http\Controllers\Admin\ReportedIssuesController;
use App\Http\Controllers\Admin\Reports\ReportController;
use App\Http\Controllers\Admin\Services\AdminCatalogServiceController;
use App\Http\Controllers\Admin\Services\CatalogController;
use App\Http\Controllers\Admin\Services\ServiceCatalogController;
use App\Http\Controllers\Admin\Services\ServiceToolsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\Showcase\ShowcaseModerationController;
use App\Http\Controllers\Admin\Support\PanelAccountDeletionRequestController;
use App\Http\Controllers\Admin\Support\PanelSupportSuggestionController;
use App\Http\Controllers\Admin\Support\PanelSupportTicketController;
use App\Http\Controllers\Admin\Tools\ToolLibraryController;
use App\Http\Controllers\Admin\Users\UserController as PanelUserController;
use App\Http\Controllers\Admin\Users\UserJobsController;
use App\Http\Controllers\Admin\Verifications\AddressVerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {

    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [AdminLoginController::class, 'create'])->name('login');
        Route::post('login', [AdminLoginController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.submit');
        Route::post('login/verify-otp', [AdminLoginOtpController::class, 'verify'])
            ->middleware('throttle:admin-login')
            ->name('login.verify-otp');
        Route::post('login/resend-otp', [AdminLoginOtpController::class, 'resend'])
            ->middleware('throttle:admin-login')
            ->name('login.resend-otp');
        Route::post('login/cancel-otp', [AdminLoginOtpController::class, 'cancel'])
            ->name('login.cancel-otp');
    });

    Route::middleware(['auth:admin', 'ensure.admin'])->group(function (): void {

        Route::post('logout', [AdminLogoutController::class, 'destroy'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('daily-review', [DailyReviewController::class, 'index'])
            ->middleware('permission:jobs.view|users.view,admin')
            ->name('daily-review.index');

        Route::middleware('permission:users.view,admin')->group(function (): void {
            Route::get('users', [PanelUserController::class, 'index'])->name('users.index');
            Route::get('users/{user}/jobs', [UserJobsController::class, 'index'])
                ->middleware('permission:jobs.view,admin')
                ->whereNumber('user')
                ->name('users.jobs.index');
            Route::get('users/{user}/audit', [PanelUserController::class, 'audit'])
                ->middleware('permission:activity_logs.view,admin')
                ->whereNumber('user')
                ->name('users.audit');
            Route::patch('users/{user}/suspend', [PanelUserController::class, 'suspend'])
                ->middleware('permission:users.suspend,admin')
                ->name('users.suspend');
            Route::patch('users/{user}/reinstate', [PanelUserController::class, 'reinstate'])
                ->middleware('permission:users.suspend,admin')
                ->name('users.reinstate');
            Route::get('users/{user}', [PanelUserController::class, 'show'])
                ->whereNumber('user')
                ->name('users.show');
            Route::patch('users/{user}/kyc/approve', [PanelUserController::class, 'approveKyc'])
                ->middleware('permission:users.kyc_approve|artisans.verify,admin')
                ->whereNumber('user')
                ->name('users.kyc.approve');
        });

        Route::middleware('permission:artisans.view,admin')->group(function (): void {
            Route::get('artisans', [ArtisanController::class, 'index'])->name('artisans.index');
            Route::get('artisans/{artisan}', [ArtisanController::class, 'show'])->name('artisans.show');
        });

        Route::middleware('permission:artisans.update,admin')->group(function (): void {
            Route::patch('artisans/{artisan}/services/{artisan_service}', [ArtisanController::class, 'updateServiceVisibility'])->name('artisans.services.visibility');
            Route::patch('artisans/{artisan}/tier/recalculate', [ArtisanController::class, 'recalculateTier'])->name('artisans.tier.recalculate');
        });

        Route::middleware('permission:artisans.verify,admin')->group(function (): void {
            Route::get('verification', [VerificationController::class, 'index'])->name('verification.index');
            Route::get('verification/certifications', [CertificationVerificationController::class, 'index'])->name('verification.certifications.index');
            Route::patch('verification/certifications/{certification}/approve', [CertificationVerificationController::class, 'approve'])->name('verification.certifications.approve');
            Route::patch('verification/certifications/{certification}/reject', [CertificationVerificationController::class, 'reject'])->name('verification.certifications.reject');
            Route::patch('verification/certifications/{certification}/need-review', [CertificationVerificationController::class, 'needReview'])->name('verification.certifications.need_review');
            Route::get('verification/guarantors', [GuarantorVerificationController::class, 'index'])->name('verification.guarantors.index');
            Route::patch('verification/guarantors/{guarantor}/approve', [GuarantorVerificationController::class, 'approve'])->name('verification.guarantors.approve');
            Route::patch('verification/guarantors/{guarantor}/reject', [GuarantorVerificationController::class, 'reject'])->name('verification.guarantors.reject');
            Route::patch('verification/guarantors/{guarantor}/request-correction', [GuarantorVerificationController::class, 'requestCorrection'])->name('verification.guarantors.request_correction');
            Route::patch('verification/{artisan}/approve', [VerificationController::class, 'approve'])->name('verification.approve');
            Route::patch('verification/{artisan}/reject', [VerificationController::class, 'reject'])->name('verification.reject');
            Route::patch('verification/{artisan}/nin-override', [VerificationController::class, 'ninOverride'])
                ->middleware('permission:artisans.nin_override,admin')
                ->name('verification.nin-override');
            Route::post('verification/{artisan}/assign-service', [VerificationController::class, 'assignService'])
                ->name('verification.assign-service');
        });

        Route::middleware('permission:identity.address_verify|artisans.verify,admin')->group(function (): void {
            Route::get('verification/addresses', [AddressVerificationController::class, 'index'])->name('verification.addresses.index');
            Route::patch('verification/addresses/{user_location}/verify', [AddressVerificationController::class, 'verify'])
                ->name('verification.addresses.verify');
        });

        Route::middleware('permission:jobs.view,admin')->group(function (): void {
            Route::get('pre-bookings', [AdminPreBookingInquiryController::class, 'index'])->name('pre-bookings.index');
            Route::get('showcase', [ShowcaseModerationController::class, 'index'])->name('showcase.index');
            Route::patch('showcase/lifetime', [ShowcaseModerationController::class, 'updateLifetime'])->name('showcase.lifetime');
            Route::patch('showcase/availability', [ShowcaseModerationController::class, 'updateAvailability'])->name('showcase.availability');
            Route::delete('showcase/{uuid}', [ShowcaseModerationController::class, 'remove'])->name('showcase.remove');
            Route::patch('showcase/reports/{id}/dismiss', [ShowcaseModerationController::class, 'dismissReport'])
                ->whereNumber('id')
                ->name('showcase.reports.dismiss');
            Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
            Route::get('sos', [JobSosDeskController::class, 'index'])->name('sos.index');
            Route::get('sos/{job_sos_alert}', [JobSosDeskController::class, 'show'])->name('sos.show');
            Route::get('disputes', [DisputeController::class, 'index'])->name('disputes.index');
            Route::get('disputes/{uuid}', [DisputeController::class, 'show'])
                ->whereUuid('uuid')
                ->name('disputes.show');
            Route::get('jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
            Route::get('reported-issues', [ReportedIssuesController::class, 'index'])->name('reported-issues.index');
            Route::patch('jobs/{job}/sos-alerts/{alertUuid}', [JobSosAlertController::class, 'update'])
                ->whereUuid('alertUuid')
                ->name('jobs.sos-alerts.update');
            Route::patch('jobs/{job}/assign', [DispatchController::class, 'assign'])
                ->middleware('permission:jobs.dispatch,admin')
                ->name('jobs.assign');
            Route::patch('jobs/{job}/accept-artisan', [DispatchController::class, 'accept'])
                ->middleware('permission:jobs.dispatch,admin')
                ->name('jobs.accept-artisan');
            Route::post('jobs/{job}/cancel', [JobController::class, 'cancel'])
                ->middleware('permission:jobs.override,admin')
                ->name('jobs.cancel');
            Route::post('jobs/{job}/complete', [JobController::class, 'complete'])
                ->middleware('permission:jobs.override,admin')
                ->name('jobs.complete');
            Route::post('jobs/{job}/restore', [JobController::class, 'restore'])
                ->middleware('permission:jobs.override,admin')
                ->name('jobs.restore');
            Route::post('jobs/{job}/redispatch', [JobController::class, 'redispatch'])
                ->middleware('permission:jobs.override,admin')
                ->name('jobs.redispatch');
        });

        Route::middleware('permission:jobs.resolve_dispute,admin')->group(function (): void {
            Route::patch('disputes/{uuid}', [DisputeController::class, 'update'])
                ->whereUuid('uuid')
                ->name('disputes.update');
            Route::post('disputes/{uuid}/resolve', [DisputeController::class, 'resolve'])
                ->whereUuid('uuid')
                ->name('disputes.resolve');
            Route::post('disputes/{uuid}/notes', [DisputeController::class, 'storeNote'])
                ->whereUuid('uuid')
                ->name('disputes.notes.store');
        });

        Route::middleware('permission:collections.view|jobs.view,admin')->prefix('collections')->name('collections.')->group(function (): void {
            Route::get('recurring-bookings', [RecurringPlanController::class, 'index'])->name('recurring.index');
            Route::get('recurring-bookings/{uuid}', [RecurringPlanController::class, 'show'])
                ->whereUuid('uuid')
                ->name('recurring.show');
            Route::post('recurring-bookings/{uuid}/cancel', [RecurringPlanController::class, 'cancel'])
                ->whereUuid('uuid')
                ->middleware('permission:jobs.override,admin')
                ->name('recurring.cancel');
        });

        Route::middleware('permission:jobs.dispatch,admin')->group(function (): void {
            Route::get('dispatch', [DispatchController::class, 'index'])->name('dispatch.index');
            Route::get('dispatch/candidates', [DispatchController::class, 'candidates'])->name('dispatch.candidates');
        });

        Route::middleware('permission:payments.view,admin')->group(function (): void {
            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/export', [PaymentController::class, 'export'])->name('payments.export');
            Route::get('payments/wallets', [AdminWalletController::class, 'index'])->name('payments.wallets');
            Route::get('payments/payouts', [AdminPayoutController::class, 'index'])->name('payments.payouts');
        });

        Route::middleware('permission:payments.payout,admin')->group(function (): void {
            Route::post('payments/payouts/{uuid}/complete', [AdminPayoutController::class, 'complete'])->name('payments.payouts.complete');
            Route::post('payments/payouts/{uuid}/processing', [AdminPayoutController::class, 'processing'])->name('payments.payouts.processing');
            Route::post('payments/payouts/{uuid}/fail', [AdminPayoutController::class, 'fail'])->name('payments.payouts.fail');
        });

        Route::middleware('permission:payments.override,admin')->group(function (): void {
            Route::post('jobs/{job}/refund', [AdminRefundController::class, 'manualRefund'])->name('jobs.refund');
            Route::post('users/{user}/wallet-adjust', [AdminRefundController::class, 'adjustWallet'])->name('users.wallet-adjust');
            Route::post('artisans/{artisan}/strikes', [AdminStrikeController::class, 'store'])->name('artisans.strikes.store');
            Route::delete('artisans/{artisan}/strikes/{strike}', [AdminStrikeController::class, 'destroy'])->name('artisans.strikes.destroy');
            Route::post('artisans/{artisan}/reinstate', [AdminStrikeController::class, 'reinstate'])->name('artisans.reinstate');
        });

        Route::middleware('permission:services.view,admin')->group(function (): void {
            Route::get('services', static fn () => redirect()->route('admin.catalog.index'))->name('services.index');
            Route::get('services/{service}/tools', [ServiceToolsController::class, 'edit'])->name('services.tools.edit');

            Route::get('marketplace-coverage', [MarketplaceCoverageController::class, 'index'])->name('marketplace-coverage.index');

            Route::get('tools', [ToolLibraryController::class, 'index'])->name('tools.index');
        });

        Route::middleware('permission:services.create,admin')->group(function (): void {
            Route::post('catalog/categories/{category}/services', [AdminCatalogServiceController::class, 'store'])
                ->name('catalog.services.store');
        });

        Route::middleware('permission:services.update,admin')->group(function (): void {
            Route::patch('catalog/services/{service}', [AdminCatalogServiceController::class, 'update'])
                ->name('catalog.services.update');
            Route::patch('catalog/services/{service}/active', [AdminCatalogServiceController::class, 'setActive'])
                ->name('catalog.services.active');
            Route::patch('services/{service}', [ServiceCatalogController::class, 'update'])->name('services.update');
            Route::post('services/{service}/tools/sync', [ServiceToolsController::class, 'sync'])->name('services.tools.sync');

            Route::patch('marketplace-coverage', [MarketplaceCoverageController::class, 'update'])->name('marketplace-coverage.update');
            Route::post('tools', [ToolLibraryController::class, 'store'])->name('tools.store');
            Route::patch('tools/{tool}', [ToolLibraryController::class, 'update'])->name('tools.update');
        });

        Route::middleware('permission:services.categories.view,admin')->group(function (): void {
            Route::get('service-categories', static fn () => redirect()->route('admin.catalog.index'))->name('service-categories.index');
        });

        Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');

        Route::middleware('permission:support.tickets.view,admin')->group(function (): void {
            Route::get('support/tickets', [PanelSupportTicketController::class, 'index'])->name('support.tickets.index');
            Route::get('support/tickets/{uuid}', [PanelSupportTicketController::class, 'show'])->name('support.tickets.show');
            Route::patch('support/tickets/{uuid}', [PanelSupportTicketController::class, 'update'])->name('support.tickets.update');
        });

        Route::middleware('permission:support.suggestions.view,admin')->group(function (): void {
            Route::get('support/suggestions', [PanelSupportSuggestionController::class, 'index'])->name('support.suggestions.index');
            Route::get('support/suggestions/{uuid}', [PanelSupportSuggestionController::class, 'show'])->name('support.suggestions.show');
            Route::patch('support/suggestions/{uuid}', [PanelSupportSuggestionController::class, 'reply'])->name('support.suggestions.reply');
        });

        Route::middleware('permission:support.deletion_requests.view,admin')->group(function (): void {
            Route::get('support/deletion-requests', [PanelAccountDeletionRequestController::class, 'index'])
                ->name('support.deletion-requests.index');
            Route::get('support/deletion-requests/{id}', [PanelAccountDeletionRequestController::class, 'show'])
                ->whereNumber('id')
                ->name('support.deletion-requests.show');
            Route::post('support/deletion-requests/{id}/process', [PanelAccountDeletionRequestController::class, 'process'])
                ->middleware('permission:support.deletion_requests.process,admin')
                ->whereNumber('id')
                ->name('support.deletion-requests.process');
            Route::post('support/deletion-requests/{id}/cancel', [PanelAccountDeletionRequestController::class, 'cancel'])
                ->middleware('permission:support.deletion_requests.process,admin')
                ->whereNumber('id')
                ->name('support.deletion-requests.cancel');
        });

        Route::middleware('permission:reports.view,admin')->group(function (): void {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/statistics', [ReportController::class, 'statistics'])->name('reports.statistics');
            Route::get('reports/export/{type}', [ReportController::class, 'export'])
                ->middleware('permission:reports.export,admin')
                ->name('reports.export');
        });

        Route::middleware(['role:super_admin,admin'])->prefix('admins')->name('admins.')->group(function (): void {
            Route::get('/', [AdminAccountController::class, 'index'])->name('index');
            Route::get('create', [AdminAccountController::class, 'create'])->name('create');
            Route::post('/', [AdminAccountController::class, 'store'])->name('store');
            Route::get('{admin}/edit', [AdminAccountController::class, 'edit'])->name('edit');
            Route::put('{admin}', [AdminAccountController::class, 'update'])->name('update');
            Route::patch('{admin}/suspend', [AdminAccountController::class, 'suspend'])->name('suspend');
        });

        Route::middleware('permission:activity_logs.view,admin')->group(function (): void {
            Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
        });

        Route::middleware('permission:platform_settings.view,admin')->group(function (): void {
            Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        });

        Route::middleware('permission:platform_settings.update,admin')->group(function (): void {
            Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
});
