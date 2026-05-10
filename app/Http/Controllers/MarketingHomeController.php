<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\MarketingComingSoon;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class MarketingHomeController extends Controller
{
    public function __invoke(): Response|InertiaResponse
    {
        if (MarketingComingSoon::shouldShow()) {
            $launch = MarketingComingSoon::launchAt();

            return response()->view('marketing.coming-soon', [
                'launchAtIso' => $launch->toIso8601String(),
                'launchLabel' => $launch->timezone(config('app.timezone'))->format('F jS, Y'),
            ]);
        }

        return Inertia::render('Welcome');
    }
}
