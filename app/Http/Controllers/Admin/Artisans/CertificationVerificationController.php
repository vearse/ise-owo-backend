<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Http\Controllers\Controller;
use App\Models\ArtisanCertification;
use App\Services\Admin\CertificationVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class CertificationVerificationController extends Controller
{
    public function __construct(
        private CertificationVerificationService $certifications,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = max(10, min(80, (int) $request->input('per_page', 25)));

        $paginator = $this->certifications->pendingQueue($perPage)->through(static function (ArtisanCertification $cert): array {
            $profile = $cert->artisanProfile;

            return [
                'id' => $cert->id,
                'title' => $cert->title,
                'issuing_body' => $cert->issuing_body,
                'issued_date' => optional($cert->issued_date)->format('Y-m-d'),
                'verification_status' => $cert->verification_status,
                'created_at' => optional($cert->created_at)->toIso8601String(),
                'service_name' => $cert->artisanService?->service?->name ?? $cert->serviceCategory?->name,
                'files' => $cert->files->map(static fn ($f): array => [
                    'id' => $f->id,
                    'file_url' => $f->file_public_url,
                    'file_type' => $f->file_type,
                ])->values()->all(),
                'artisan' => [
                    'profile_id' => $profile?->id,
                    'name' => $profile?->user?->name,
                    'years_experience' => $profile?->years_experience,
                    'total_jobs' => $profile?->total_jobs,
                    'tier' => $profile?->tier,
                ],
            ];
        });

        return Inertia::render('Admin/Artisans/CertificationVerification', [
            'certificationsPaginator' => $paginator,
            'filters' => [
                'per_page' => $perPage,
            ],
        ]);
    }

    public function approve(ArtisanCertification $certification): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $this->certifications->approve($certification, $admin);

        return back()->with('success', 'Certification approved.');
    }

    public function reject(Request $request, ArtisanCertification $certification): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $this->certifications->reject($certification, $admin, (string) $data['rejection_reason']);

        return back()->with('success', 'Certification rejected.');
    }

    public function needReview(Request $request, ArtisanCertification $certification): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $data = $request->validate([
            'admin_review_note' => ['required', 'string', 'max:80'],
        ]);

        $this->certifications->needReview($certification, $admin, (string) $data['admin_review_note']);

        return back()->with('success', 'Sent back to artisan with note.');
    }
}
