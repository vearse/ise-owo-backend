<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AdminCatalogService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    private const CACHE_KEYS = [
        'api:v1:services_catalog_v9',
        'api:v1:services_catalog_v8',
        'api:v1:services_catalog_v7',
        'api:v1:services_catalog_v5',
        'api:v1:services_catalog_v4',
        'api:v1:services_catalog_v3',
        'api:v1:services_catalog_flat_v1',
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createService(ServiceCategory $category, array $payload, ?Admin $actor = null): Service
    {
        $slug = $this->resolveSlug($category, (string) ($payload['slug'] ?? ''), (string) $payload['name']);

        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => $payload['name'],
            'slug' => $slug,
            'description' => $payload['description'] ?? null,
            'icon' => $payload['icon'] ?? null,
            'price' => $payload['price'],
            'avg_hours' => $payload['avg_hours'] ?? null,
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ]);

        $this->syncPackages($service, $payload['packages'] ?? []);

        $this->clearCatalogCache();
        $this->logActivity($actor, 'catalog.service.created', $service);

        return $service->fresh(['packages']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateService(Service $service, array $payload, ?Admin $actor = null): Service
    {
        $category = $service->category ?? ServiceCategory::query()->findOrFail($service->service_category_id);
        $slug = isset($payload['slug']) && $payload['slug'] !== ''
            ? $this->resolveSlug($category, (string) $payload['slug'], (string) ($payload['name'] ?? $service->name), $service->id)
            : $service->slug;

        $service->update([
            'name' => $payload['name'] ?? $service->name,
            'slug' => $slug,
            'description' => array_key_exists('description', $payload) ? $payload['description'] : $service->description,
            'icon' => array_key_exists('icon', $payload) ? $payload['icon'] : $service->icon,
            'price' => $payload['price'] ?? $service->price,
            'avg_hours' => array_key_exists('avg_hours', $payload) ? $payload['avg_hours'] : $service->avg_hours,
            'sort_order' => array_key_exists('sort_order', $payload) ? (int) $payload['sort_order'] : $service->sort_order,
        ]);

        if (isset($payload['packages']) && is_array($payload['packages'])) {
            $this->syncPackages($service, $payload['packages']);
        }

        $this->clearCatalogCache();
        $this->logActivity($actor, 'catalog.service.updated', $service);

        return $service->fresh(['packages']);
    }

    public function setServiceActive(Service $service, bool $active, ?Admin $actor = null): Service
    {
        $service->update(['is_active' => $active]);
        $this->clearCatalogCache();
        $this->logActivity($actor, $active ? 'catalog.service.activated' : 'catalog.service.deactivated', $service);

        return $service->fresh();
    }

    public function clearCatalogCache(): void
    {
        foreach (self::CACHE_KEYS as $key) {
            Cache::forget($key);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $packages
     */
    private function syncPackages(Service $service, array $packages): void
    {
        $keptIds = [];

        foreach ($packages as $index => $tier) {
            if (! is_array($tier) || empty($tier['name'])) {
                continue;
            }

            $attrs = [
                'name' => $tier['name'],
                'description' => $tier['description'] ?? null,
                'price' => $tier['price'],
                'estimated_hours' => $tier['estimated_hours'] ?? null,
                'requires_materials' => (bool) ($tier['requires_materials'] ?? false),
                'sort_order' => (int) ($tier['sort_order'] ?? $index),
                'is_active' => (bool) ($tier['is_active'] ?? true),
            ];

            if (! empty($tier['id'])) {
                $pkg = ServicePackage::query()
                    ->where('service_id', $service->id)
                    ->whereKey((int) $tier['id'])
                    ->first();
                if ($pkg !== null) {
                    $pkg->update($attrs);
                    $keptIds[] = $pkg->id;

                    continue;
                }
            }

            $pkg = ServicePackage::query()->updateOrCreate(
                ['service_id' => $service->id, 'name' => $tier['name']],
                $attrs,
            );
            $keptIds[] = $pkg->id;
        }

        if ($keptIds !== []) {
            ServicePackage::query()
                ->where('service_id', $service->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        }
    }

    private function resolveSlug(ServiceCategory $category, string $slugInput, string $name, ?int $exceptServiceId = null): string
    {
        $base = $slugInput !== '' ? Str::slug($slugInput) : Str::slug($name);
        if ($base === '') {
            throw ValidationException::withMessages(['slug' => ['Could not generate a slug from the service name.']]);
        }

        $slug = $base;
        $n = 1;
        while ($this->slugExists($category->id, $slug, $exceptServiceId)) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }

    private function slugExists(int $categoryId, string $slug, ?int $exceptServiceId): bool
    {
        $q = Service::query()
            ->where('service_category_id', $categoryId)
            ->where('slug', $slug);

        if ($exceptServiceId !== null) {
            $q->where('id', '!=', $exceptServiceId);
        }

        return $q->exists();
    }

    private function logActivity(?Admin $actor, string $event, Service $service): void
    {
        if ($actor === null) {
            return;
        }

        $this->audit->log(
            action: $event,
            auditable: $service,
            actor: $actor,
            metadata: [
                'service_id' => $service->id,
                'slug' => $service->slug,
                'is_active' => $service->is_active,
            ],
        );
    }
}
