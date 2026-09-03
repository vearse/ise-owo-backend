<?php

use App\Http\Controllers\AccountDeletionRequestController;
use App\Http\Controllers\ArtisanProfileLinkController;
use App\Http\Controllers\GuarantorConfirmController;
use App\Http\Controllers\MarketingHomeController;
use App\Http\Controllers\PublicServicesListController;
use App\Http\Controllers\WalletTopUpLinkController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', MarketingHomeController::class);

Route::get('/.well-known/apple-app-site-association', [ArtisanProfileLinkController::class, 'appleAppSiteAssociation'])
    ->name('deeplink.apple-app-site-association');
Route::get('/.well-known/assetlinks.json', [ArtisanProfileLinkController::class, 'androidAssetLinks'])
    ->name('deeplink.assetlinks');

Route::get('/artisan/{username}', [ArtisanProfileLinkController::class, 'show'])
    ->where('username', '[a-zA-Z0-9_-]+')
    ->name('artisan.profile.link');

Route::get('/wallet/top-up/callback', [WalletTopUpLinkController::class, 'callback'])
    ->name('wallet.top-up.callback');

Route::redirect('/favicon.ico', '/images/favicon/favicon.ico', 301);

Route::get('/services', fn () => Inertia::render('Services'));
Route::get('/services/list', PublicServicesListController::class);
Route::get('/about', fn () => Inertia::render('About'));
Route::get('/code-of-conduct', fn () => Inertia::render('CodeOfConduct'));
Route::get('/privacy-policy', fn () => Inertia::render('PrivacyPolicy'));
Route::get('/terms', fn () => Inertia::render('Terms'));
Route::get('/faq', fn () => Inertia::render('Faq'));

Route::get('/guarantors/confirm/{token}', [GuarantorConfirmController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('guarantors.confirm.show');
Route::post('/guarantors/confirm/{token}', [GuarantorConfirmController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('guarantors.confirm.store');

// Account Deletion
Route::get('/delete-account', [AccountDeletionRequestController::class, 'show'])
    ->name('delete-account.show');
Route::post('/delete-account', [AccountDeletionRequestController::class, 'store'])
    ->middleware('throttle:account_deletion')
    ->name('delete-account.store');

Route::redirect('/for-you', '/services');
Route::redirect('/safety', '/code-of-conduct');
