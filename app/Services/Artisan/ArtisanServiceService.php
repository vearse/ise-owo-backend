<?php

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\ArtisanServicePackage;
use App\Models\Service;
use App\Models\ServicePackage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanServiceService
{
    public const MAX_SERVICES = 5;

    public const MAX_PACKAGES_PER_SERVICE = 4;

    public function listForProfile(ArtisanProfile $profile): Collection
    {
        return $profile->services()
            ->with([
                'service.packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'serviceCategory',
                'packages',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForVocational(ArtisanProfile $profile): array
    {
        $rows = $profile->services()
            ->with([
                'service.packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'packages',
            ])
            ->orderBy('id')
            ->get();

        return $rows->map(function (ArtisanService $s) {
            $catalogPackages = $s->service?->packages ?? collect();
            $expectations = $catalogPackages->isNotEmpty()
                ? $catalogPackages->map(fn (ServicePackage $p) => [
                    'name' => $p->name,
                    'description' => $p->description,
                    'estimated_hours' => $p->estimated_hours !== null ? (float) $p->estimated_hours : null,
                    'requires_materials' => (bool) $p->requires_materials,
                    'source' => 'catalog',
                ])
                : $s->packages->map(fn (ArtisanServicePackage $p) => [
                    'name' => $p->name,
                    'description' => $p->description,
                    'estimated_hours' => $p->estimated_hours !== null ? (float) $p->estimated_hours : null,
                    'requires_materials' => (bool) $p->requires_materials,
                    'price' => (float) $p->price,
                    'source' => 'artisan',
                ]);

            return [
                'artisan_service_id' => $s->id,
                'service_id' => $s->service_id,
                'title' => $s->service?->name ?? $s->serviceCategory?->name,
                'icon' => $s->service?->icon,
                'expectation_packages' => $expectations->values()->all(),
            ];
        })->all();
    }

    /**
     * @param  array{
     *     service_id: int,
     *     price_type?: string,
     *     price_amount?: ?float,
     *     years_experience?: int,
     *     description?: ?string,
     *     packages: list<array{name: string, price: float|int, label?: ?string, description?: ?string, estimated_hours?: ?float, requires_materials?: bool}>
     * }  $data
     */
    public function add(ArtisanProfile $profile, array $data): ArtisanService
    {
        if ($profile->profile_status !== 'approved' && $profile->services()->count() >= 1) {
            throw ValidationException::withMessages([
                'service_id' => ['You can only add one service until you are verified. Edit your existing service instead.'],
            ]);
        }

        $countBefore = $profile->services()->count();
        $serviceId = (int) $data['service_id'];
        $catalog = Service::query()->find($serviceId);
        if (! $catalog) {
            throw ValidationException::withMessages(['service_id' => ['Invalid service.']]);
        }

        $trashed = ArtisanService::onlyTrashed()
            ->where('artisan_profile_id', $profile->id)
            ->where('service_id', $serviceId)
            ->first();

        if ($trashed) {
            if ($countBefore >= self::MAX_SERVICES) {
                throw ValidationException::withMessages([
                    'service_id' => ['You can offer at most '.self::MAX_SERVICES.' services.'],
                ]);
            }
            $priceType = $data['price_type'] ?? 'hourly';
            $priceAmount = array_key_exists('price_amount', $data) ? $data['price_amount'] : null;
            if ($priceAmount === null && $catalog->price !== null) {
                $priceAmount = $catalog->price;
                $priceType = 'hourly';
            }
            $trashed->restore();
            $trashed->forceFill([
                'service_category_id' => $catalog->service_category_id,
                'price_type' => $priceType,
                'price_amount' => $priceAmount,
                'years_experience' => $data['years_experience'] ?? 0,
                'description' => $data['description'] ?? null,
                'status' => 'active',
            ])->save();
            $row = $trashed->fresh();
        } else {
            if ($countBefore >= self::MAX_SERVICES) {
                throw ValidationException::withMessages([
                    'service_id' => ['You can offer at most '.self::MAX_SERVICES.' services.'],
                ]);
            }

            if ($profile->services()->where('service_id', $serviceId)->exists()) {
                throw ValidationException::withMessages(['service_id' => ['This service is already on your profile.']]);
            }

            $priceType = $data['price_type'] ?? 'hourly';
            $priceAmount = array_key_exists('price_amount', $data) ? $data['price_amount'] : null;
            if ($priceAmount === null && $catalog->price !== null) {
                $priceAmount = $catalog->price;
                $priceType = 'hourly';
            }

            $row = $profile->services()->create([
                'service_id' => $serviceId,
                'service_category_id' => $catalog->service_category_id,
                'price_type' => $priceType,
                'price_amount' => $priceAmount,
                'years_experience' => $data['years_experience'] ?? 0,
                'description' => $data['description'] ?? null,
                'status' => 'active',
            ]);
        }

        if ($countBefore === 0) {
            $profile->forceFill(['preferred_catalog_service_id' => $row->service_id])->save();
        }

        $this->syncPackagesFromRequest($row, $data['packages']);
        $row->refresh();
        $this->mirrorFirstPackagePriceToRow($row);
        $row->refresh();
        $this->applyOnboardingPrimary($profile, $row);
        $this->syncProfileYearsExperience($profile);

        return $row->fresh(['service', 'serviceCategory', 'packages']);
    }

    /**
     * @param  array{
     *     price_type?: string,
     *     price_amount?: ?float,
     *     years_experience?: int,
     *     description?: ?string,
     *     materials_included?: ?bool,
     *     packages?: list<array{name: string, price: float|int, label?: ?string, description?: ?string, estimated_hours?: ?float, requires_materials?: bool}>
     * }  $data
     */
    public function update(ArtisanService $row, array $data): ArtisanService
    {
        $fill = [];
        if (array_key_exists('price_type', $data)) {
            $fill['price_type'] = $data['price_type'];
        }
        if (array_key_exists('price_amount', $data)) {
            $fill['price_amount'] = $data['price_amount'];
        }
        if (array_key_exists('years_experience', $data)) {
            $fill['years_experience'] = $data['years_experience'];
        }
        if (array_key_exists('description', $data)) {
            $fill['description'] = $data['description'];
        }
        if (array_key_exists('materials_included', $data)) {
            $fill['materials_included'] = $data['materials_included'];
        }
        $row->fill($fill);

        if (isset($data['packages'])) {
            $this->syncPackagesFromRequest($row, $data['packages']);
        }

        $row->save();

        if (isset($data['packages'])) {
            $row->refresh();
            $this->mirrorFirstPackagePriceToRow($row);
        }

        $this->syncProfileYearsExperience($row->artisanProfile);

        return $row->fresh(['service', 'serviceCategory', 'packages']);
    }

    /**
     * @param  list<array{name: string, price: float|int, label?: ?string, description?: ?string, estimated_hours?: ?float, requires_materials?: bool}>  $packages
     */
    public function syncPackagesFromRequest(ArtisanService $row, array $packages): void
    {
        $packages = array_values($packages);
        $catalogPackages = ServicePackage::query()
            ->where('service_id', (int) $row->service_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($catalogPackages->isNotEmpty()) {
            $this->syncPackagesAgainstCatalogTemplates($row, $packages, $catalogPackages);

            return;
        }

        if (count($packages) < 1 || count($packages) > self::MAX_PACKAGES_PER_SERVICE) {
            throw ValidationException::withMessages([
                'packages' => ['Provide between 1 and '.self::MAX_PACKAGES_PER_SERVICE.' packages.'],
            ]);
        }

        foreach ($packages as $p) {
            $name = trim((string) ($p['name'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages([
                    'packages' => ['Each package needs a name.'],
                ]);
            }
        }

        DB::transaction(function () use ($row, $packages): void {
            $row->packages()->delete();
            foreach ($packages as $i => $p) {
                $row->packages()->create([
                    'name' => mb_substr(trim((string) $p['name']), 0, 160),
                    'label' => isset($p['label']) ? mb_substr(trim((string) $p['label']), 0, 160) : null,
                    'description' => isset($p['description']) ? mb_substr(trim((string) $p['description']), 0, 5000) : null,
                    'price' => max(0, (float) ($p['price'] ?? 0)),
                    'estimated_hours' => isset($p['estimated_hours']) ? (float) $p['estimated_hours'] : null,
                    'requires_materials' => (bool) ($p['requires_materials'] ?? false),
                    'sort_order' => $i,
                    'is_active' => true,
                ]);
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     */
    private function syncPackagesAgainstCatalogTemplates(ArtisanService $row, array $packages, $catalogPackages): void
    {
        $templates = collect($catalogPackages)->values()->all();

        $packages = array_values($packages);
        if (count($packages) !== count($templates)) {
            throw ValidationException::withMessages([
                'packages' => ['Supply exactly '.count($templates).' package price lines for this service.'],
            ]);
        }

        DB::transaction(function () use ($row, $packages, $templates): void {
            $row->packages()->delete();

            foreach ($templates as $i => $catalog) {
                $p = $packages[$i] ?? [];
                $incomingName = trim((string) ($p['name'] ?? ''));
                if (
                    $incomingName !== ''
                    && mb_strtolower($incomingName) !== mb_strtolower(trim((string) $catalog->name))
                ) {
                    throw ValidationException::withMessages([
                        'packages' => ['Packages must stay aligned with "{'.trim((string) $catalog->name).'}".'],
                    ]);
                }

                $row->packages()->create([
                    'name' => $catalog->name,
                    'label' => $catalog->label,
                    'description' => $catalog->description,
                    'price' => max(0, (float) ($p['price'] ?? 0)),
                    'estimated_hours' => $catalog->estimated_hours !== null ? (float) $catalog->estimated_hours : null,
                    'requires_materials' => (bool) $catalog->requires_materials,
                    'sort_order' => (int) $catalog->sort_order,
                    'is_active' => true,
                ]);
            }
        });
    }

    private function mirrorFirstPackagePriceToRow(ArtisanService $row): void
    {
        $first = $row->packages()->orderBy('sort_order')->first();
        if (! $first) {
            return;
        }
        $price = (float) $first->price;
        $row->forceFill([
            'price_type' => $price > 0 ? 'fixed' : 'negotiable',
            'price_amount' => $price > 0 ? $price : null,
        ])->save();
    }

    private function applyOnboardingPrimary(ArtisanProfile $profile, ArtisanService $row): void
    {
        if ($profile->profile_status === 'approved') {
            return;
        }
        $profile->services()->where('id', '!=', $row->id)->update(['is_primary' => false]);
        $row->forceFill(['is_primary' => true])->save();
    }

    public function syncProfileYearsExperience(ArtisanProfile $profile): void
    {
        $fromServices = (int) $profile->services()->max('years_experience');
        $current = (int) ($profile->years_experience ?? 0);
        $next = max($current, $fromServices);
        if ($next !== $current) {
            $profile->forceFill(['years_experience' => $next])->save();
        }
    }

    public function delete(ArtisanService $service): void
    {
        if ($service->is_primary) {
            throw ValidationException::withMessages([
                'service' => ['You cannot delete your primary service.'],
            ]);
        }

        $profile = $service->artisanProfile;
        $activeCount = $profile->services()->where('status', 'active')->count();
        if ($service->status === 'active' && $activeCount <= 1) {
            throw ValidationException::withMessages([
                'service' => ['You must keep at least one active service.'],
            ]);
        }

        $catalogId = (int) $service->service_id;
        $wasPreferred = (int) $profile->preferred_catalog_service_id === $catalogId;

        $service->delete();

        if ($wasPreferred) {
            $replacement = $profile->services()->where('status', 'active')->orderBy('id')->first();
            $profile->forceFill([
                'preferred_catalog_service_id' => $replacement?->service_id,
            ])->save();
        }

        $this->syncProfileYearsExperience($profile);
    }

    public function pause(ArtisanService $service): void
    {
        $profile = $service->artisanProfile;
        if ((int) $profile->preferred_catalog_service_id === (int) $service->service_id) {
            throw ValidationException::withMessages([
                'status' => ['You cannot pause your preferred service.'],
            ]);
        }

        $activeOthers = $profile->services()->where('id', '!=', $service->id)->where('status', 'active')->exists();
        if (! $activeOthers && $service->status === 'active') {
            throw ValidationException::withMessages([
                'status' => ['You cannot pause your last active service.'],
            ]);
        }

        $service->forceFill(['status' => 'paused'])->save();
    }

    public function activate(ArtisanService $service): void
    {
        if ($service->artisanProfile->services()->count() >= self::MAX_SERVICES && $service->status === 'paused') {
            $activeCount = $service->artisanProfile->services()->where('status', 'active')->count();
            if ($activeCount >= self::MAX_SERVICES) {
                throw ValidationException::withMessages([
                    'status' => ['Maximum active services reached.'],
                ]);
            }
        }

        $service->forceFill(['status' => 'active'])->save();
    }

    public function setPreferred(ArtisanProfile $profile, int $catalogServiceId): void
    {
        if (! $profile->services()->where('service_id', $catalogServiceId)->exists()) {
            throw ValidationException::withMessages([
                'service_id' => ['Add this service to your profile first.'],
            ]);
        }

        $profile->forceFill(['preferred_catalog_service_id' => $catalogServiceId])->save();
    }

    /**
     * When preferred catalog service is missing from current (non-deleted) offerings, pick the first row.
     */
    public function reconcilePreferredCatalogService(ArtisanProfile $profile): void
    {
        $profile->refresh();
        $ids = $profile->services()->pluck('service_id')->map(static fn ($id) => (int) $id)->all();
        if ($ids === []) {
            $profile->forceFill(['preferred_catalog_service_id' => null])->save();

            return;
        }

        $pref = $profile->preferred_catalog_service_id;
        if ($pref === null || ! in_array((int) $pref, $ids, true)) {
            $first = $profile->services()->orderBy('id')->first();
            $profile->forceFill(['preferred_catalog_service_id' => $first?->service_id])->save();
        }
    }

    /**
     * @param  list<array{service_id:int, price_type?:string, price_amount?:float|null, description?:string|null}>  $items
     */
    public function syncFromRequest(ArtisanProfile $profile, array $items): void
    {
        DB::transaction(function () use ($profile, $items): void {
            if (count($items) > self::MAX_SERVICES) {
                throw ValidationException::withMessages([
                    'services' => ['At most '.self::MAX_SERVICES.' services allowed.'],
                ]);
            }

            if (count($items) < 1) {
                throw ValidationException::withMessages(['services' => ['Select at least one service.']]);
            }

            $ids = [];
            foreach ($items as $row) {
                $sid = (int) ($row['service_id'] ?? 0);
                if ($sid < 1 || ! Service::query()->whereKey($sid)->exists()) {
                    continue;
                }
                $ids[] = $sid;
            }

            $ids = array_values(array_unique($ids));
            if (count($ids) < 1) {
                throw ValidationException::withMessages(['services' => ['No valid services provided.']]);
            }

            $profile->services()->whereNotIn('service_id', $ids)->get()->each(function (ArtisanService $s): void {
                $s->delete();
            });

            foreach ($items as $row) {
                $sid = (int) ($row['service_id'] ?? 0);
                if (! in_array($sid, $ids, true)) {
                    continue;
                }
                $catalog = Service::query()->find($sid);
                if (! $catalog) {
                    continue;
                }
                $existing = ArtisanService::withTrashed()
                    ->where('artisan_profile_id', $profile->id)
                    ->where('service_id', $sid)
                    ->first();
                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->forceFill([
                        'service_category_id' => $catalog->service_category_id,
                        'price_type' => $row['price_type'] ?? 'negotiable',
                        'price_amount' => $row['price_amount'] ?? null,
                        'status' => 'active',
                    ])->save();
                } else {
                    ArtisanService::query()->create([
                        'artisan_profile_id' => $profile->id,
                        'service_id' => $sid,
                        'service_category_id' => $catalog->service_category_id,
                        'price_type' => $row['price_type'] ?? 'negotiable',
                        'price_amount' => $row['price_amount'] ?? null,
                        'years_experience' => (int) ($profile->years_experience ?? 0),
                        'status' => 'active',
                    ]);
                }
            }

            $this->reconcilePreferredCatalogService($profile);
            $this->syncProfileYearsExperience($profile);

            foreach ($profile->services()->withCount('packages')->get() as $svc) {
                if ((int) $svc->packages_count === 0) {
                    $amt = $svc->price_amount !== null && $svc->price_amount !== '' ? (float) $svc->price_amount : 0.0;
                    $this->syncPackagesFromRequest($svc, [
                        ['name' => 'Standard', 'price' => $amt],
                    ]);
                    $this->mirrorFirstPackagePriceToRow($svc->fresh());
                }
            }
        });
    }
}
