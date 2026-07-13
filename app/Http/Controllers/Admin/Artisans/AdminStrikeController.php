<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanStrike;
use App\Services\Artisan\StrikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminStrikeController extends Controller
{
    public function __construct(private StrikeService $strikes) {}

    public function store(Request $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $data = $request->validate([
            'reason_code' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:2000'],
            'suspension_hours' => ['required', 'numeric', 'min:4', 'max:6'],
        ]);

        $this->strikes->addStrike(
            profile: $artisan,
            reasonCode: $data['reason_code'],
            description: $data['description'],
            job: null,
            issuedBy: null,
            hoursOverride: (float) $data['suspension_hours'],
        );

        return redirect()->back()->with('success', 'Manual strike issued.');
    }

    public function destroy(Request $request, ArtisanProfile $artisan, ArtisanStrike $strike): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if ((int) $strike->artisan_profile_id !== (int) $artisan->id) {
            abort(404);
        }

        $data = $request->validate([
            'clear_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->strikes->clearStrike($strike, $admin, $data['clear_reason'] ?? null);

        return redirect()->back()->with('success', 'Strike cleared.');
    }

    public function reinstate(Request $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->strikes->reinstateNow($artisan, $admin, $data['reason'] ?? null);

        return redirect()->back()->with('success', 'Artisan reinstated.');
    }
}
