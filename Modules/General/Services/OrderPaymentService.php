<?php

namespace Modules\General\Services;

use App\Enums\AppointmentOrderPaymentStatus;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Enums\PaymentStatusEnum;
use Throwable;

class OrderPaymentService
{
    /**
     * Initialize and process payment
     */
    public function process(
        $order,
        $request
    ): array {

        $paymentMethod = $request->payment_method;

        if (
            $paymentMethod === 'credit' ||
            (float) $request->grand_total <= 0
        ) {
            return ['status' => 'skipped'];
        }

        try {
            $paymentService = new PaymentService($paymentMethod);

            $paymentOptions = [
                'return_url' => route('api.payment.success', [
                    'order'      => $order->uuid,
                    'gateway' => $request->payment_method,
                ]),
                'cancel_url' => route('api.payment.cancel', [
                    'order'      => $order->uuid,
                    'gateway' => $request->payment_method,
                ]),
                'order_uuid'        => $order->uuid,
                'email'             => $request->email,
                'description'       => 'Order Confirmation with Code: ' . $order->code,
                // 'payment_method'    => 'pm_card_visa',
                'payment_method_id' => $request->stripe_token ?? null,
            ];

            $paymentResponse = $paymentService->process(
                (float) $request->grand_total,
                $paymentOptions
            );

            if (!isset($paymentResponse['id'])) {
                throw new \Exception('Invalid payment response');
            }

            // Instant success gateways (Stripe, Wallets, etc.)
            if ($paymentMethod === 'stripe') {
                if ($paymentResponse['status'] === 'succeeded') {
                    $order->update([
                        'payment_status'   => PaymentStatusEnum::COMPLETED->value,
                        'gateway_response' => json_encode($paymentResponse),
                    ]);

                    return ['status' => 'paid'];
                }

                if ($paymentResponse['status'] === 'requires_action') {
                    return [
                        'status'       => 'redirect',
                        'redirect_url' => $paymentResponse['client_secret'],
                    ];
                }

                throw new \Exception('Stripe payment not completed');
            }

            // Redirect-based gateways
            return [
                'status'       => 'redirect',
                'redirect_url' => $paymentResponse['redirect_url'] ?? null,
                'response'     => $paymentResponse,
            ];
        } catch (Throwable $e) {
            Log::error('Payment Error', [
                'id'      => $order->uuid,
                'message' => $e->getMessage(),
            ]);

            throw new \Exception('Payment initialization failed');
        }
    }
}
