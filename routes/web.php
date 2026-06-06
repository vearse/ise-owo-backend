<?php

use App\Http\Controllers\AccountDeletionRequestController;
use App\Http\Controllers\MarketingHomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', MarketingHomeController::class);

Route::get('/services', fn () => Inertia::render('Services'));
Route::get('/services/list', fn () => Inertia::render('Services/List'));
Route::get('/about', fn () => Inertia::render('About'));
Route::get('/code-of-conduct', fn () => Inertia::render('CodeOfConduct'));
Route::get('/privacy-policy', fn () => Inertia::render('PrivacyPolicy'));
Route::get('/terms', fn () => Inertia::render('Terms'));
Route::get('/faq', fn () => Inertia::render('Faq'));

// Account Deletion
Route::get('/delete-account', [AccountDeletionRequestController::class, 'show'])
    ->name('delete-account.show');
Route::post('/delete-account', [AccountDeletionRequestController::class, 'store'])
    ->middleware('throttle:account_deletion')
    ->name('delete-account.store');

Route::redirect('/for-you', '/services');
Route::redirect('/safety', '/code-of-conduct');
