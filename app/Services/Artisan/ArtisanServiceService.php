<?php

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanServiceService
{
    public const MAX_SERVICES = 5;

    public function listForProfile(ArtisanProfile $profile): Collection
    {
        return $profile->services()->with(['service', 'serviceCategory'])->orderBy('id')->get();
    }

    /**
     * @param  array{service_id: int, price_type?: string, price_amount?: ?float, years_experience?: int, description?: ?string}  $data
     */
    public function add(ArtisanProfile $profile, array $data): ArtisanService
    {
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

        return $row;
    }

    /**
     * @param  array{price_type?: string, price_amount?: ?float, years_experience?: int, description?: ?string}  $data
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
        $row->fill($fill)->save();

        return $row->fresh();
    }

    public function delete(ArtisanService $service): void
    {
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
    }

    public function pause(ArtisanService $service): void
    {
        $profile = $service->artisanProfile;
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
                        'years_experience' => 0,
                        'status' => 'active',
                    ]);
                }
            }

            $this->reconcilePreferredCatalogService($profile);
        });
    }
}
