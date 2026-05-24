<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;
use App\Models\UserSetting;

final class CustomerWorkspace
{
    /** Plain customers and artisans browsing the customer shell may book jobs. */
    public static function mayActAsBookingCustomer(User $user): bool
    {
        if ($user->user_type === UserType::User) {
            return true;
        }

        if ($user->user_type === UserType::Artisan) {
            UserSetting::initializeUserDefaults((int) $user->id);
            $prefs = UserSetting::mergedPreferencesForUser((int) $user->id);

            return ($prefs['browse_as_customer'] ?? false) === true;
        }

        return false;
    }
}
