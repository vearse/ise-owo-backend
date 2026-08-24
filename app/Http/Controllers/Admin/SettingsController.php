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
            'artisan_browse_card_section_header' => AppSetting::getString(
                AppSetting::KEY_ARTISAN_BROWSE_CARD_SECTION_HEADER,
                AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_SECTION_HEADER,
            ),
            'artisan_browse_card_headlines' => AppSetting::getJsonStringArray(
                AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINES,
                AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINES,
            ),
            'artisan_browse_card_headline_rotate_hours' => (int) round(
                AppSetting::getInt(
                    AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
                    AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
                ) / 3600
            ),
            'artisan_browse_card_promo_line_2' => AppSetting::getString(
                AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_2,
                AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_2,
            ),
            'artisan_browse_card_promo_line_3' => AppSetting::getString(
                AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_3,
                AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_3,
            ),
            'video_upload_max_mb' => (int) round(
                AppSetting::getInt(
                    AppSetting::KEY_VIDEO_UPLOAD_MAX_BYTES,
                    AppSetting::DEFAULT_VIDEO_UPLOAD_MAX_BYTES,
                ) / (1024 * 1024)
            ),
            'showcase_max_active' => AppSetting::getInt(
                AppSetting::KEY_SHOWCASE_MAX_ACTIVE,
                AppSetting::DEFAULT_SHOWCASE_MAX_ACTIVE,
            ),
            'showcase_lifetime_hours' => AppSetting::getInt(
                AppSetting::KEY_SHOWCASE_LIFETIME_HOURS,
                AppSetting::DEFAULT_SHOWCASE_LIFETIME_HOURS,
            ),
            'showcase_open' => AppSetting::getBool(
                AppSetting::KEY_SHOWCASE_OPEN,
                AppSetting::DEFAULT_SHOWCASE_OPEN,
            ),
            'showcase_opens_at' => AppSetting::getString(AppSetting::KEY_SHOWCASE_OPENS_AT, ''),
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
            'artisan_browse_card_section_header' => ['required', 'string', 'max:120'],
            'artisan_browse_card_headlines' => ['required', 'string', 'max:2000'],
            'artisan_browse_card_headline_rotate_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'artisan_browse_card_promo_line_2' => ['required', 'string', 'max:120'],
            'artisan_browse_card_promo_line_3' => ['required', 'string', 'max:120'],
            'video_upload_max_mb' => ['required', 'integer', 'min:1', 'max:500'],
            'showcase_max_active' => ['required', 'integer', 'min:1', 'max:2'],
            'showcase_lifetime_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'showcase_open' => ['required', 'boolean'],
            'showcase_opens_at' => ['nullable', 'string', 'max:64'],
        ]);

        $opensAtRaw = trim((string) ($data['showcase_opens_at'] ?? ''));
        if ($opensAtRaw !== '') {
            try {
                $opensAtRaw = \Carbon\CarbonImmutable::parse($opensAtRaw)->toIso8601String();
            } catch (\Throwable) {
                return redirect()->back()->withErrors([
                    'showcase_opens_at' => 'Enter a valid date and time for Showcase open.',
                ]);
            }
        }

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

        $headlines = array_values(array_filter(
            array_map(
                static fn (string $line): string => mb_substr(trim($line), 0, 120),
                preg_split('/\r\n|\r|\n/', (string) $data['artisan_browse_card_headlines']) ?: [],
            ),
            static fn (string $line): bool => $line !== '',
        ));

        if (count($headlines) > 10) {
            return redirect()->back()->withErrors([
                'artisan_browse_card_headlines' => 'Provide at most 10 headlines (one per line).',
            ]);
        }

        if ($headlines === []) {
            return redirect()->back()->withErrors([
                'artisan_browse_card_headlines' => 'Provide at least one headline.',
            ]);
        }

        AppSetting::putString(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_SECTION_HEADER,
            mb_substr(trim((string) $data['artisan_browse_card_section_header']), 0, 120),
        );

        AppSetting::putJsonStringArray(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINES,
            $headlines,
        );

        AppSetting::putInt(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
            (int) $data['artisan_browse_card_headline_rotate_hours'] * 3600,
        );

        AppSetting::putString(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_2,
            mb_substr(trim((string) $data['artisan_browse_card_promo_line_2']), 0, 120),
        );

        AppSetting::putString(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_3,
            mb_substr(trim((string) $data['artisan_browse_card_promo_line_3']), 0, 120),
        );

        AppSetting::putInt(
            AppSetting::KEY_VIDEO_UPLOAD_MAX_BYTES,
            (int) $data['video_upload_max_mb'] * 1024 * 1024,
        );

        AppSetting::putInt(
            AppSetting::KEY_SHOWCASE_MAX_ACTIVE,
            (int) $data['showcase_max_active'],
        );

        AppSetting::putInt(
            AppSetting::KEY_SHOWCASE_LIFETIME_HOURS,
            (int) $data['showcase_lifetime_hours'],
        );

        AppSetting::putBool(
            AppSetting::KEY_SHOWCASE_OPEN,
            (bool) $data['showcase_open'],
        );

        AppSetting::putString(
            AppSetting::KEY_SHOWCASE_OPENS_AT,
            $opensAtRaw,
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
