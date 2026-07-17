<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Artisan profile submit nudge
    |--------------------------------------------------------------------------
    |
    | Daily reminders for artisans who started their profile (> min completion)
    | but have not yet submitted for admin review. Capped at max_send_count.
    |
    */
    'min_completion_percent' => 20,

    'max_send_count' => 3,

    'interval_days' => 1,

    'titles' => [
        1 => 'Keep building your profile',
        2 => 'You\'re making progress',
        3 => 'Last reminder — submit your profile',
    ],

    'bodies' => [
        1 => 'You\'re {completion}% done. Finish your profile so customers can find and trust you on Ise Owo.',
        2 => 'Your profile is {completion}% complete. A few more steps and you can submit for review.',
        3 => 'You\'re {completion}% done — submit your profile for review to start getting booked.',
    ],

    'ready_to_submit_titles' => [
        1 => 'Ready to submit for review',
        2 => 'Submit your profile for review',
        3 => 'Last reminder — submit for review',
    ],

    'ready_to_submit_bodies' => [
        1 => 'Your profile is {completion}% complete. Submit for review to get verified on Ise Owo.',
        2 => 'You\'re ready — submit your profile for review and we\'ll take it from there.',
        3 => 'Final reminder: submit your profile for review to unlock bookings.',
    ],

];
