<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PreBookingInquiry;
use App\Models\User;

class PreBookingInquiryPolicy
{
    public function view(User $user, PreBookingInquiry $inquiry): bool
    {
        return $inquiry->isParticipant((int) $user->id);
    }

    public function send(User $user, PreBookingInquiry $inquiry): bool
    {
        return $inquiry->isParticipant((int) $user->id);
    }

    public function convert(User $user, PreBookingInquiry $inquiry): bool
    {
        return (int) $inquiry->customer_id === (int) $user->id;
    }

    public function close(User $user, PreBookingInquiry $inquiry): bool
    {
        return $inquiry->isParticipant((int) $user->id);
    }
}
