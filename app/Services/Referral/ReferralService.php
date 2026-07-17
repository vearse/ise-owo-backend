<?php

namespace App\Services\Referral;

use App\Models\User;

class ReferralService
{
    public function applyReferralToNewUser(User $newUser, ?string $rawCode): void
    {
        if ($rawCode === null || trim($rawCode) === '') {
            return;
        }

        $code = strtoupper(trim($rawCode));
        $referrer = User::query()->where('referral_code', $code)->lockForUpdate()->first();
        if (! $referrer || $referrer->id === $newUser->id) {
            //   if (! $referrer) {
            //     throw ValidationException::withMessages(['referral_code' => ['Invalid referral code.']]);
            // }
            // if ($referrer->id === $newUser->id) {
            //     throw ValidationException::withMessages(['referral_code' => ['Invalid referral code.']]);
            // }
            // TODO: Review later whether invalid referral codes should be logged or surfaced differently.
            return;
        }

        $newUser->forceFill(['referred_by_user_id' => $referrer->id])->save();
        $referrer->increment('referral_signup_count');
    }
}
