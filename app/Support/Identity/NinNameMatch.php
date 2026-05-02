<?php

namespace App\Support\Identity;

use App\Models\User;
use Illuminate\Support\Str;

final class NinNameMatch
{
    /**
     * @return array{verified: bool, percent: float}
     */
    public static function matchesProfile(User $user, string $first, string $last): array
    {
        $first = trim($first);
        $last = trim($last);
        $qoreName = trim($first.' '.$last);
        $userName = Str::lower(trim($user->name));
        $qoreNorm = Str::lower($qoreName);
        similar_text($userName, $qoreNorm, $pct);

        $verified = $pct >= 80.0
            || ($first !== '' && $last !== '' && str_contains($userName, Str::lower($first)) && str_contains($userName, Str::lower($last)));

        return ['verified' => $verified, 'percent' => $pct];
    }
}
