<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

final class AppMarketingController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'customer_explainer_video_url' => (string) config('marketing.customer_explainer_video_url'),
                'artisan_explainer_video_url' => (string) config('marketing.artisan_explainer_video_url'),
                'artisan_browse_card' => [
                    'section_header' => AppSetting::getString(
                        AppSetting::KEY_ARTISAN_BROWSE_CARD_SECTION_HEADER,
                        AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_SECTION_HEADER,
                    ),
                    'headlines' => AppSetting::getJsonStringArray(
                        AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINES,
                        AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINES,
                    ),
                    'headline_rotate_seconds' => AppSetting::getInt(
                        AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
                        AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
                    ),
                    'promo_line_2' => AppSetting::getString(
                        AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_2,
                        AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_2,
                    ),
                    'promo_line_3' => AppSetting::getString(
                        AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_3,
                        AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_3,
                    ),
                ],
            ],
        ]);
    }
}
