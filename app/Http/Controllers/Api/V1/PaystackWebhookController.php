<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\CustomerPaymentMethodService;
use App\Services\Payments\TopUpService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaystackWebhookController extends Controller
{
    public function __construct(
        private TopUpService $topUp,
        private CustomerPaymentMethodService $paymentMethods,
    ) {}

    public function __invoke(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = $request->header('x-paystack-signature');

        $this->topUp->handleWebhook($payload, $signature, $this->paymentMethods);

        return response()->json(['status' => 'ok']);
    }
}
