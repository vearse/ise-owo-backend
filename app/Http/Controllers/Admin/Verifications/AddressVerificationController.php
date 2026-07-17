<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Verifications;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyUserLocationAddressRequest;
use App\Models\Admin;
use App\Models\UserLocation;
use App\Services\Admin\AdminAddressVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class AddressVerificationController extends Controller
{
    public function __construct(
        private AdminAddressVerificationService $addressVerification,
    ) {}

    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['pending', 'need_review', 'verified'], true) ? $tab : 'pending';
        $perPage = (int) $request->input('per_page', 25);
        $paginator = match ($tab) {
            'verified' => $this->addressVerification->paginateVerified($perPage),
            'need_review' => $this->addressVerification->paginateNeedReview($perPage),
            default => $this->addressVerification->paginatePending($perPage),
        };

        $rows = collect($paginator->items())->map(function (UserLocation $loc): array {
            $user = $loc->user;

            return [
                'id' => $loc->id,
                'user_id' => $loc->user_id,
                'user_name' => $user?->name ?? '—',
                'user_phone' => $user?->phone,
                'user_email' => $user?->email,
                'user_type' => $user?->user_type instanceof \BackedEnum
                    ? (string) $user->user_type->value
                    : (is_string($user?->user_type) ? $user->user_type : null),
                'label' => $loc->label,
                'street_address' => $loc->street_address,
                'area' => $loc->area,
                'state_name' => $loc->state?->name,
                'lga_name' => $loc->lga?->name,
                'country_name' => $loc->country?->name,
                'address_verification_status' => $loc->address_verification_status,
                'address_verified' => $loc->address_verified,
                'reference_id' => $loc->address_verification_reference_id,
                'manual_note' => $loc->address_manual_verification_note,
                'manual_verified_at' => $loc->address_manual_verified_at?->toIso8601String(),
                'manual_verified_by' => $loc->addressManualVerifiedByAdmin?->name,
                'updated_at' => $loc->updated_at?->toIso8601String(),
            ];
        })->values()->all();

        return Inertia::render('Admin/Verifications/AddressVerification', [
            'locationsPaginator' => [
                'data' => $rows,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
            'activeTab' => $tab,
        ]);
    }

    public function verify(VerifyUserLocationAddressRequest $request, UserLocation $user_location): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $decision = (bool) $request->validated('decision');
        $this->addressVerification->applyManualDecision(
            $user_location,
            $admin,
            $decision,
            $request->validated('note')
        );

        return redirect()->back()->with('success', $decision ? 'Address marked verified.' : 'Address marked for customer update.');
    }
}
