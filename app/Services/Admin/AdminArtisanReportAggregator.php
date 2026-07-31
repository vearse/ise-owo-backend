<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use Illuminate\Database\Eloquent\Builder;

final class AdminArtisanReportAggregator
{
    /** @var list<string> */
    public const PROFILE_STATUS_OPTIONS = [
        '',
        'approved',
        'pending_review',
        'draft',
        'incomplete',
        'rejected',
    ];

    /**
     * @return list<array{id: int, name: string, total: int}>
     */
    public function artisansByCategory(?string $profileStatus, ?int $stateId = null): array
    {
        $q = ArtisanService::query()
            ->join('artisan_profiles', 'artisan_profiles.id', '=', 'artisan_services.artisan_profile_id')
            ->join('services', 'services.id', '=', 'artisan_services.service_id')
            ->join('service_categories', 'service_categories.id', '=', 'services.service_category_id')
            ->whereNull('artisan_services.deleted_at')
            ->where('artisan_services.status', 'active');

        $this->applyProfileStatus($q, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($q, $stateId);

        /** @var list<object{id: int|string, name: string, total: int|string}> $rows */
        $rows = $q
            ->selectRaw('service_categories.id as id, service_categories.name as name, COUNT(DISTINCT artisan_profiles.id) as total')
            ->groupBy('service_categories.id', 'service_categories.name')
            ->orderByDesc('total')
            ->orderBy('service_categories.name')
            ->get()
            ->all();

        return array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'total' => (int) $row->total,
        ], $rows);
    }

    /**
     * @return list<array{id: int, name: string, category_id: int, category_name: string, total: int}>
     */
    public function artisanServicesWithCategory(?string $profileStatus, ?int $stateId = null): array
    {
        $q = ArtisanService::query()
            ->join('artisan_profiles', 'artisan_profiles.id', '=', 'artisan_services.artisan_profile_id')
            ->join('services', 'services.id', '=', 'artisan_services.service_id')
            ->join('service_categories', 'service_categories.id', '=', 'services.service_category_id')
            ->whereNull('artisan_services.deleted_at')
            ->where('artisan_services.status', 'active');

        $this->applyProfileStatus($q, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($q, $stateId);

        /** @var list<object{id: int|string, name: string, category_id: int|string, category_name: string, total: int|string}> $rows */
        $rows = $q
            ->selectRaw('services.id as id, services.name as name, service_categories.id as category_id, service_categories.name as category_name, COUNT(DISTINCT artisan_profiles.id) as total')
            ->groupBy('services.id', 'services.name', 'service_categories.id', 'service_categories.name')
            ->orderBy('service_categories.name')
            ->orderByDesc('total')
            ->orderBy('services.name')
            ->get()
            ->all();

        return array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'category_id' => (int) $row->category_id,
            'category_name' => (string) $row->category_name,
            'total' => (int) $row->total,
        ], $rows);
    }

    /**
     * @return list<array{id: int, name: string, total: int}>
     */
    public function artisansByService(?string $profileStatus, ?int $stateId = null): array
    {
        $q = ArtisanService::query()
            ->join('artisan_profiles', 'artisan_profiles.id', '=', 'artisan_services.artisan_profile_id')
            ->join('services', 'services.id', '=', 'artisan_services.service_id')
            ->whereNull('artisan_services.deleted_at')
            ->where('artisan_services.status', 'active');

        $this->applyProfileStatus($q, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($q, $stateId);

        /** @var list<object{id: int|string, name: string, total: int|string}> $rows */
        $rows = $q
            ->selectRaw('services.id as id, services.name as name, COUNT(DISTINCT artisan_profiles.id) as total')
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->orderBy('services.name')
            ->get()
            ->all();

        return array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'total' => (int) $row->total,
        ], $rows);
    }

    /**
     * @param  list<array{id: int, name: string, total: int}>  $byCategory
     * @param  list<array{id: int, name: string, category_id: int, category_name: string, total: int}>  $byService
     * @param  list<array{id: int, name: string, total: int}>  $byState
     * @param  list<array{id: int, name: string, total: int}>  $byLga
     * @return array{
     *     total_profiles: int,
     *     with_active_services: int,
     *     with_base_state: int,
     *     categories: int,
     *     services: int,
     *     states: int,
     *     lgas: int
     * }
     */
    public function summary(
        ?string $profileStatus,
        array $byCategory,
        array $byService,
        array $byState,
        ?int $stateId = null,
        array $byLga = [],
    ): array {
        $profileQuery = ArtisanProfile::query();
        $this->applyProfileStatus($profileQuery, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($profileQuery, $stateId);

        $withServicesQuery = ArtisanProfile::query()
            ->whereHas('services', static function (Builder $q): void {
                $q->where('status', 'active')->whereNull('deleted_at');
            });
        $this->applyProfileStatus($withServicesQuery, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($withServicesQuery, $stateId);

        $withStateQuery = ArtisanProfile::query()->whereNotNull('base_state_id');
        $this->applyProfileStatus($withStateQuery, $profileStatus, 'artisan_profiles.profile_status');
        $this->applyStateFilter($withStateQuery, $stateId);

        return [
            'total_profiles' => (int) $profileQuery->count(),
            'with_active_services' => (int) $withServicesQuery->count(),
            'with_base_state' => (int) $withStateQuery->count(),
            'categories' => count($byCategory),
            'services' => count($byService),
            'states' => count($byState),
            'lgas' => count($byLga),
        ];
    }

    /**
     * @return list<array{id: int, name: string, total: int}>
     */
    public function artisansByState(?string $profileStatus): array
    {
        $q = ArtisanProfile::query()
            ->join('states', 'states.id', '=', 'artisan_profiles.base_state_id')
            ->whereNotNull('artisan_profiles.base_state_id');

        $this->applyProfileStatus($q, $profileStatus, 'artisan_profiles.profile_status');

        /** @var list<object{id: int|string, name: string, total: int|string}> $rows */
        $rows = $q
            ->selectRaw('states.id as id, states.name as name, COUNT(artisan_profiles.id) as total')
            ->groupBy('states.id', 'states.name')
            ->orderByDesc('total')
            ->orderBy('states.name')
            ->get()
            ->all();

        return array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'total' => (int) $row->total,
        ], $rows);
    }

    /**
     * @return list<array{id: int, name: string, total: int}>
     */
    public function artisansByLga(?string $profileStatus, int $stateId): array
    {
        $q = ArtisanProfile::query()
            ->join('lgas', 'lgas.id', '=', 'artisan_profiles.base_lga_id')
            ->where('artisan_profiles.base_state_id', $stateId)
            ->whereNotNull('artisan_profiles.base_lga_id');

        $this->applyProfileStatus($q, $profileStatus, 'artisan_profiles.profile_status');

        /** @var list<object{id: int|string, name: string, total: int|string}> $rows */
        $rows = $q
            ->selectRaw('lgas.id as id, lgas.name as name, COUNT(artisan_profiles.id) as total')
            ->groupBy('lgas.id', 'lgas.name')
            ->orderByDesc('total')
            ->orderBy('lgas.name')
            ->get()
            ->all();

        return array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'total' => (int) $row->total,
        ], $rows);
    }

    public function normalizeProfileStatus(?string $raw): ?string
    {
        $value = $raw !== null ? trim($raw) : '';
        if ($value === '') {
            return null;
        }

        return in_array($value, self::PROFILE_STATUS_OPTIONS, true) && $value !== ''
            ? $value
            : null;
    }

    public function normalizeStateId(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $id = (int) $raw;

        return $id > 0 ? $id : null;
    }

    /**
     * @param  Builder<ArtisanProfile>|Builder<ArtisanService>  $query
     */
    private function applyProfileStatus(Builder $query, ?string $profileStatus, string $column): void
    {
        if ($profileStatus === null || $profileStatus === '') {
            return;
        }

        $query->where($column, $profileStatus);
    }

    /**
     * @param  Builder<ArtisanProfile>|Builder<ArtisanService>  $query
     */
    private function applyStateFilter(Builder $query, ?int $stateId): void
    {
        if ($stateId === null || $stateId <= 0) {
            return;
        }

        $query->where('artisan_profiles.base_state_id', $stateId);
    }
}
