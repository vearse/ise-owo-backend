<?php

namespace Database\Seeders;

use App\Models\ArtisanServicePackage;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\User;
use Illuminate\Database\Seeder;

class ServicePackageSeeder extends Seeder
{
    use ServicePackagesData;

    public function run(): void
    {
        $this->buildTierMap();
        $this->seedPackages();
        // $this->seedArtisanPackages();
    }

    private function seedPackages(): void
    {
        foreach ($this->tierMap as $slug => $tiers) {
            $service = Service::where('slug', $slug)->first();
            if (! $service) {
                $this->command?->warn("Service not found for slug: {$slug}");

                continue;
            }

            foreach ($tiers as $index => $tier) {
                ServicePackage::updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'name' => $tier['name'],
                    ],
                    array_merge($tier, ['sort_order' => $index, 'is_active' => true])
                );
            }
        }
    }

    private function seedArtisanPackages(): void
    {
        // Get all artisans (users with artisan role)
        $artisans = User::whereHas('roles', function ($query) {
            $query->where('name', 'artisan');
        })->get();

        if ($artisans->isEmpty()) {
            $this->command?->warn('No artisans found. Skipping artisan service package seeding.');
            return;
        }

        foreach ($artisans as $artisan) {
            foreach ($this->tierMap as $slug => $tiers) {
                $service = Service::where('slug', $slug)->first();
                if (! $service) {
                    continue;
                }

                foreach ($tiers as $index => $tier) {
                    ArtisanServicePackage::updateOrCreate(
                        [
                            'artisan_id' => $artisan->id,
                            'service_id' => $service->id,
                            'name' => $tier['name'],
                        ],
                        array_merge($tier, ['sort_order' => $index, 'is_active' => true])
                    );
                }
            }
        }
    }
}
