<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

final class AppMarketingController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'customer_explainer_video_url' => (string) config('marketing.customer_explainer_video_url'),
                'artisan_explainer_video_url' => (string) config('marketing.artisan_explainer_video_url'),
            ],
        ]);
    }
}
