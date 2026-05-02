<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        unset($request);

        return Inertia::render('Admin/Payments/Index', []);
    }

    public function payouts(Request $request): Response
    {
        unset($request);

        return Inertia::render('Admin/Payments/Payouts', []);
    }
}
