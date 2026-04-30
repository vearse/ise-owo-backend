<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        Country::query()->updateOrCreate(
            ['code' => 'NG'],
            [
                'name' => 'Nigeria',
                'phone_code' => '+234',
                'currency_code' => 'NGN',
                'currency_symbol' => '₦',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Country::query()->updateOrCreate(
            ['code' => 'GH'],
            [
                'name' => 'Ghana',
                'phone_code' => '+233',
                'currency_code' => 'GHS',
                'currency_symbol' => 'GH₵',
                'is_active' => false,
                'sort_order' => 99,
            ]
        );
    }
}
