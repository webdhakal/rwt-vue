<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\General\Services\PaymentService;

class PaymentController extends Controller
{
    public function processPayment(Request $request)
    {
        try {
            $paymentService = new PaymentService($request->input('gateway', 'stripe'));

            $result = $paymentService->process(
                (float) $request->input('amount'),
                [
                    'currency'   => $request->input('currency', 'USD'),
                    'token'      => $request->input('stripe_token'), // For Stripe
                    'order_id'   => $request->input('order_id'),  // For PayHere
                    'return_url' => route('payment.success'),
                    'notify_url' => route('payment.notify'),
                ]
            );

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function refund(Request $request)
    {
        $gatewayName = $request->input('gateway', 'stripe');

        try {
            $paymentService = new PaymentService($gatewayName);
            $result = $paymentService->refund(
                $request->input('transaction_id'),
                $request->input('amount')
            );
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return $this->successResponse($result);
    }

    public function listGateways()
    {
        $gateways = PaymentService::getActiveGateways();
        return $this->successResponse($gateways);
    }
}
