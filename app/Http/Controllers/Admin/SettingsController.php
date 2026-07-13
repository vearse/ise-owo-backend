<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\Audit\AuditService;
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
