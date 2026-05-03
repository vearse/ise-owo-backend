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
        $profile = trim(implode(' ', array_filter([
            $user->first_name,
            $user->middle_name,
            $user->last_name,
        ], static fn ($p) => $p !== null && trim((string) $p) !== '')));
        $userName = Str::lower($profile !== '' ? $profile : trim((string) $user->name));
        $qoreNorm = Str::lower($qoreName);
        similar_text($userName, $qoreNorm, $pct);

        $verified = $pct >= 80.0
            || ($first !== '' && $last !== '' && str_contains($userName, Str::lower($first)) && str_contains($userName, Str::lower($last)));

        return ['verified' => $verified, 'percent' => $pct];
    }
}
