<?php

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanAvailabilityService
{
    /**
     * @param  list<array{day_of_week:int, start_time:string, end_time:string, is_available?:bool}>  $rows
     */
    public function upsertWeekly(ArtisanProfile $profile, array $rows): void
    {
        if (count($rows) !== 7) {
            throw ValidationException::withMessages(['schedule' => ['Provide exactly 7 days (0–6).']]);
        }

        $days = array_column($rows, 'day_of_week');
        sort($days);
        if ($days !== range(0, 6)) {
            throw ValidationException::withMessages(['schedule' => ['Days must be 0–6 exactly once each.']]);
        }

        DB::transaction(function () use ($profile, $rows): void {
            $profile->availability()->delete();
            foreach ($rows as $row) {
                $profile->availability()->create([
                    'day_of_week' => (int) $row['day_of_week'],
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                    'is_available' => $row['is_available'] ?? true,
                ]);
            }
        });
    }
}
