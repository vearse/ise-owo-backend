<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class StateLgaSeeder extends Seeder
{
    private const ACTIVE_STATES = [
        'Lagos',
        'Ogun',
        'Anambra',
        'Federal Capital Territory',
        'Oyo',
        'Rivers',
        'Abia',
        'Ondo',
        'Enugu',
        'Osun',
        'Kwara',
        'Edo',
        'Kaduna',
        'Kano',
        'Delta',
        "Cross River",
        'Plateau',
    ];

    public function run(): void
    {
        $ng = Country::query()->where('code', 'NG')->firstOrFail();
        $path = database_path('data/statesAndLocalGov.json');
        if (! File::exists($path)) {
            $this->command->error('Missing database/data/statesAndLocalGov.json — run download or add file.');

            return;
        }

        /** @var list<array{state: string, senatorial_districts: list<string>, lgas: list<array{name: string, description: string}>}> $rows */
        $rows = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            $stateName = $row['state'];
            $active = in_array($stateName, self::ACTIVE_STATES, true);

            $state = State::query()->updateOrCreate(
                [
                    'country_id' => $ng->id,
                    'name' => $stateName,
                ],
                [
                    'code' => null,
                    'is_active' => $active,
                ]
            );

            foreach ($row['lgas'] as $lgaData) {
                // Handle both old (string) and new (array) formats
                $lgaName = is_array($lgaData) ? $lgaData['name'] : $lgaData;
                $lgaDescription = is_array($lgaData) ? $lgaData['description'] : null;

                Lga::query()->updateOrCreate(
                    [
                        'state_id' => $state->id,
                        'name' => $lgaName,
                    ],
                    [
                        'is_active' => $active,
                        'description' => $lgaDescription,
                    ]
                );
            }
        }
    }
}
