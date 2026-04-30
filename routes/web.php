<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome'));

Route::get('/who-we-are', fn () => Inertia::render('WhoWeAre'));

Route::redirect('/what-we-are', '/who-we-are', 301);
