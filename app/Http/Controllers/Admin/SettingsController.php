<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\Audit\AuditService;
use App\Services\Mobile\MobileAppVersionService;
use App\Services\Payments\PlatformFeesPromoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user();

        return Inertia::render('Admin/Settings/Index', [
            'customer_booking_kyc_job_threshold' => AppSetting::getInt(
                AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD,
                2
            ),
            'chat_open_at_job_status' => AppSetting::getString(
                AppSetting::KEY_CHAT_OPEN_AT_JOB_STATUS,
                JobStatus::Accepted->value,
            ),
            'fees_free_until' => AppSetting::getString(
                AppSetting::KEY_FEES_FREE_UNTIL,
                PlatformFeesPromoService::DEFAULT_FEES_FREE_UNTIL,
            ),
            'fees_promo_active' => app(PlatformFeesPromoService::class)->isActive(),
            'pre_booking_inactivity_hours' => AppSetting::getInt(
                AppSetting::KEY_PRE_BOOKING_INACTIVITY_HOURS,
                (int) config('pre_booking_chat.inactivity_hours', 72),
            ),
            'pre_booking_expiry_nudge_hours' => AppSetting::getInt(
                AppSetting::KEY_PRE_BOOKING_EXPIRY_NUDGE_HOURS,
                (int) config('pre_booking_chat.expiry_nudge_hours_before', 12),
            ),
            'recurring_billing_weekly_day' => AppSetting::getInt(
                AppSetting::KEY_RECURRING_BILLING_WEEKLY_DAY,
                3,
            ),
            'recurring_billing_monthly_day' => AppSetting::getInt(
                AppSetting::KEY_RECURRING_BILLING_MONTHLY_DAY,
                28,
            ),
            'mobile_latest_version' => app(MobileAppVersionService::class)->latestVersion(),
            'mobile_require_latest' => app(MobileAppVersionService::class)->requireLatest(),
            'mobile_latest_version_default' => trim((string) config('mobile_app.latest_version', '1.0.0')),
            'job_status_options' => array_map(
                static fn (JobStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                [
                    JobStatus::Pending,
                    JobStatus::Dispatching,
                    JobStatus::Accepted,
                    JobStatus::OnTheWay,
                    JobStatus::ArtisanArrived,
                    JobStatus::InProgress,
                    JobStatus::Completed,
                ],
            ),
            'canUpdate' => $admin !== null && $admin->can('platform_settings.update'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $allowedStatuses = implode(',', array_map(
            static fn (JobStatus $status): string => $status->value,
            JobStatus::cases(),
        ));

        $data = $request->validate([
            'customer_booking_kyc_job_threshold' => ['required', 'integer', 'min:0', 'max:500'],
            'chat_open_at_job_status' => ['required', 'string', 'in:'.$allowedStatuses],
            'fees_free_until' => ['required', 'date'],
            'pre_booking_inactivity_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'pre_booking_expiry_nudge_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'recurring_billing_weekly_day' => ['required', 'integer', 'min:1', 'max:7'],
            'recurring_billing_monthly_day' => ['required', 'integer', 'min:1', 'max:28'],
            'mobile_latest_version' => ['required', 'string', 'max:32', 'regex:/^\d+(\.\d+){0,3}$/'],
            'mobile_require_latest' => ['required', 'boolean'],
        ]);

        AppSetting::putInt(
            AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD,
            (int) $data['customer_booking_kyc_job_threshold'],
        );

        AppSetting::putString(
            AppSetting::KEY_CHAT_OPEN_AT_JOB_STATUS,
            (string) $data['chat_open_at_job_status'],
        );

        AppSetting::putString(
            AppSetting::KEY_FEES_FREE_UNTIL,
            (string) $data['fees_free_until'],
        );

        AppSetting::putInt(
            AppSetting::KEY_PRE_BOOKING_INACTIVITY_HOURS,
            (int) $data['pre_booking_inactivity_hours'],
        );

        AppSetting::putInt(
            AppSetting::KEY_PRE_BOOKING_EXPIRY_NUDGE_HOURS,
            (int) $data['pre_booking_expiry_nudge_hours'],
        );

        AppSetting::putInt(
            AppSetting::KEY_RECURRING_BILLING_WEEKLY_DAY,
            (int) $data['recurring_billing_weekly_day'],
        );

        AppSetting::putInt(
            AppSetting::KEY_RECURRING_BILLING_MONTHLY_DAY,
            (int) $data['recurring_billing_monthly_day'],
        );

        AppSetting::putString(
            AppSetting::KEY_MOBILE_LATEST_VERSION,
            trim((string) $data['mobile_latest_version']),
        );

        AppSetting::putBool(
            AppSetting::KEY_MOBILE_REQUIRE_LATEST,
            (bool) $data['mobile_require_latest'],
        );

        $admin = $request->user('admin');
        if ($admin !== null) {
            $this->audit->log(
                action: 'admin.settings.updated',
                actor: $admin,
                metadata: $data,
            );
        }

        return redirect()->back()->with('success', 'Platform settings updated.');
    }
}
