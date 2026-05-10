<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NinOverrideVerificationRequest;
use App\Http\Requests\Admin\RejectVerificationRequest;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Services\Admin\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class VerificationController extends Controller
{
    public function __construct(
        private VerificationService $verification,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 25);
        $perPage = max(10, min(80, $perPage));

        $bucketRaw = (string) $request->input('bucket', 'submitted');
        $bucket = in_array($bucketRaw, ['incomplete', 'submitted', 'verified'], true)
            ? $bucketRaw
            : 'submitted';

        $paginator = $this->verification->verificationQueueBucket($bucket, $perPage);

        $detailIdRaw = $request->input('detail');
        $detailId = is_numeric($detailIdRaw) ? (int) $detailIdRaw : null;

        $detail = null;
        if ($detailId !== null) {
            $detail = ArtisanProfile::query()
                ->with(['user.kyc', 'preferredCatalogService', 'services.service', 'certifications'])
                ->whereKey($detailId)
                ->first();
        }

        if ($detail === null) {
            $first = collect($paginator->items())->first();
            $detail = $first instanceof ArtisanProfile
                ? $first->fresh(['user.kyc', 'preferredCatalogService', 'services.service', 'certifications'])
                : null;
        }

        return Inertia::render('Admin/Artisans/Verification', [
            'profilesPaginator' => $paginator,
            'filters' => [
                'detail' => $detailId ?? ($detail instanceof ArtisanProfile ? $detail->id : null),
                'per_page' => $perPage,
                'bucket' => $bucket,
            ],
            'detail' => $detail,
        ]);
    }

    public function approve(ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->verification->approveArtisan($artisan, $admin, []);

        return redirect()->back()->with('success', 'Artisan verified.');
    }

    public function reject(RejectVerificationRequest $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->verification->rejectArtisan($artisan, $admin, ['reason' => $request->string('reason')->toString()]);

        return redirect()->back()->with('success', 'Draft rejected.');
    }

    public function ninOverride(NinOverrideVerificationRequest $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $validated = [];
        if ($request->has('nin_verified')) {
            $validated['nin_verified'] = $request->boolean('nin_verified');
        }
        if ($request->filled('nin_status')) {
            $validated['nin_status'] = $request->string('nin_status')->toString();
        }
        $validated['reason'] = $request->string('reason')->toString();
        if ($request->filled('admin_details')) {
            $validated['admin_details'] = $request->string('admin_details')->toString();
        }

        $this->verification->ninOverride($artisan, $admin, $validated);

        return redirect()->back()->with('success', 'NIN record updated.');
    }
}
