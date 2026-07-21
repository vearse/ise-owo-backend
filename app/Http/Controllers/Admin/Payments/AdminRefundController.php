<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Job;
use App\Models\User;
use App\Services\Admin\AdminWalletOverrideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminRefundController extends Controller
{
    public function __construct(private AdminWalletOverrideService $overrides) {}

    public function manualRefund(Request $request, Job $job): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $this->overrides->manualRefund($admin, $job, $data['reason']);

        return redirect()->back()->with('success', 'Manual refund processed.');
    }

    public function adjustWallet(Request $request, User $user): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $data = $request->validate([
            'delta_kobo' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $this->overrides->adjustBalance($admin, $user, (int) $data['delta_kobo'], $data['reason']);

        return redirect()->back()->with('success', 'Wallet balance adjusted.');
    }
}
