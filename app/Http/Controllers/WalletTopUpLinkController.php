<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

final class WalletTopUpLinkController extends Controller
{
    public function callback(Request $request): View
    {
        $reference = trim((string) ($request->query('reference') ?? $request->query('trxref') ?? ''));

        return view('marketing.wallet-top-up-callback', [
            'reference' => $reference,
            'customSchemes' => config('deeplink.custom_schemes', []),
            'playStoreUrl' => (string) config('deeplink.play_store_url'),
            'appStoreUrl' => (string) config('deeplink.app_store_url'),
        ]);
    }
}
