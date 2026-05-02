<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Support\ApiUserFormatter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ArtisanController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $q = ArtisanProfile::query()
            ->with(['user:id,name,phone,avatar', 'baseState:id,name', 'baseLga:id,name']);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->whereHas('user', function ($uq) use ($escaped): void {
                    $uq->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                        ->orWhere('phone', 'like', $escaped);
                });
            }
        }

        if ($request->filled('profile_status')) {
            $raw = $request->string('profile_status')->toString();
            if ($raw !== '') {
                $q->where('profile_status', $raw);
            }
        }

        $profiles = $q->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        /** @phpstan-ignore-next-line */
        $profiles->through(static function (ArtisanProfile $p): array {
            $bits = [$p->baseLga?->name, $p->baseState?->name];

            return [
                'id' => $p->id,
                'profile_status' => is_string($p->profile_status) ? $p->profile_status : (string) $p->profile_status,
                'is_available' => (bool) $p->is_available,
                'user' => $p->user
                    ? ['id' => $p->user->id, 'name' => $p->user->name, 'phone' => $p->user->phone]
                    : null,
                'avatar_url' => $p->user ? ApiUserFormatter::publicAvatarUrl($p->user->avatar) : null,
                'primary_label' => $p->user?->name ?? 'Artisan '.$p->id,
                'secondary_line' => trim(($p->user?->phone ?? '—').' · '.trim(implode(', ', array_filter($bits))))
                    ?: trim($p->user?->phone ?? ''),
                'status_label' => is_string($p->profile_status) ? str_replace('_', ' ', $p->profile_status) : '—',
                'created_at' => optional($p->created_at)->toIso8601String(),
                'updated_at' => optional($p->updated_at)->toIso8601String(),
            ];
        });

        return Inertia::render('Admin/Artisans/Index', [
            'profilesPaginator' => $profiles,
            'filters' => [
                'search' => $request->input('search'),
                'profile_status' => $request->input('profile_status'),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function show(ArtisanProfile $artisan): Response
    {
        $artisan->loadMissing(['user', 'services.service', 'baseState', 'baseLga', 'certifications']);

        return Inertia::render('Admin/Artisans/Show', [
            'profile' => $artisan,
        ]);
    }
}
