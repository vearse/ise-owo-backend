<?php

use App\Http\Controllers\MarketingHomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', MarketingHomeController::class);

Route::get('/who-we-are', fn () => Inertia::render('WhoWeAre'));

Route::redirect('/what-we-are', '/who-we-are', 301);
