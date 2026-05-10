<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $admin = $request->user();

        return Inertia::render('Admin/Settings/Index', [
            'customer_booking_kyc_job_threshold' => AppSetting::getInt(
                AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD,
                2
            ),
            'canUpdate' => $admin !== null && $admin->can('platform_settings.update'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_booking_kyc_job_threshold' => ['required', 'integer', 'min:0', 'max:500'],
        ]);

        AppSetting::putInt(
            AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD,
            (int) $data['customer_booking_kyc_job_threshold'],
        );

        return redirect()->back()->with('success', 'Platform settings updated.');
    }
}
