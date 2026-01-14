<?php

namespace Modules\General\Services\PaymentGateways;

use Exception;
use Illuminate\Support\Facades\Log;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Modules\General\Services\PaymentGateways\Contracts\PaymentGatewayInterface;

class PayPalGateway implements PaymentGatewayInterface
{
    protected $paypal;
    protected $config;

    public function initialize(array $config): self
    {
        $this->config = $this->transformPaypalConfig($config);
        $this->paypal = new PayPalClient($this->config);
        try {
            $this->paypal->setApiCredentials($this->config);
            $token = $this->paypal->getAccessToken();
            $this->paypal->setAccessToken($token);
        } catch (Exception $e) {
            Log::error('PayPal Init Error: ' . $e->getMessage());
            throw new Exception('PayPal initialization failed: ' . $e->getMessage());
        }

        return $this;
    }

    public function processPayment(float $amount, array $options): array
    {
        try {
            $order = $this->paypal->createOrder([
                "intent" => "CAPTURE",
                "application_context" => [
                    "return_url" => $options['return_url'],
                    "cancel_url" => $options['cancel_url'],
                    "brand_name" => $this->config['brand_name'] ?? config('app.name')
                ],
                "purchase_units" => [
                    [
                        "amount" => [
                            "currency_code" => $options['currency'] ?? 'USD',
                            "value" => number_format($amount, 2)
                        ],
                        "reference_id" => $options['order_uuid'] ?? null
                    ]
                ]
            ]);

            if (!isset($order['id'])) {
                Log::error('PayPal Order Error: ' . json_encode($order));
                throw new Exception('Failed to create PayPal order');
            }

            return [
                'id' => $order['id'],
                'redirect_url' => collect($order['links'])->firstWhere('rel', 'approve')['href']
            ];
        } catch (Exception $e) {
            Log::error('PayPal Payment Error: ' . $e->getMessage());
            throw new Exception('Payment processing failed: ' . $e->getMessage());
        }
    }

    public function refund(string $transactionId, float $amount): array
    {
        return [];
        // try {
        //     // First get capture ID from transaction
        //     $captureId = $this->getCaptureId($transactionId);

        //     $refund = $this->paypal->refundCapturedPayment(
        //         $captureId,
        //         $amount,
        //         'Refund request'
        //     );

        //     return [
        //         'id' => $refund['id'],
        //         'status' => $refund['status'],
        //         'amount' => $refund['amount']['value']
        //     ];

        // } catch (Exception $e) {
        //     Log::error('PayPal Refund Error: ' . $e->getMessage());
        //     throw new Exception('Refund failed: ' . $e->getMessage());
        // }
    }

    public function getTransactionStatus(string $transactionId): array
    {
        try {
            $order = $this->paypal->showOrderDetails($transactionId);
            $status = strtoupper($order['status']);

            if ($status === 'APPROVED') {
                $capture = $this->captureOrder($transactionId);
                $status = $capture['status'];
            }

            return [
                'status' => $status,
                'amount' => $order['purchase_units'][0]['amount']['value'],
                'currency' => $order['purchase_units'][0]['amount']['currency_code'],
                'created_at' => now()->parse($order['create_time'])->toDateTimeString(),
                'raw' => $order
            ];
        } catch (Exception $e) {
            Log::error('PayPal Status Error: ' . $e->getMessage());
            throw new Exception('Status check failed: ' . $e->getMessage());
        }
    }

    private function captureOrder(string $orderId): array
    {
        try {
            $capture = $this->paypal->capturePaymentOrder($orderId);

            if ($capture['status'] !== 'COMPLETED') {
                throw new Exception('Capture failed: ' . json_encode($capture));
            }

            return [
                'status' => $capture['status'],
                'capture_id' => $capture['id']
            ];
        } catch (Exception $e) {
            Log::error('PayPal Capture Error: ' . $e->getMessage());
            throw new Exception('Payment capture failed: ' . $e->getMessage());
        }
    }


    private function transformPaypalConfig($config): array
    {
        $mode = env('APP_ENV', 'local');
        return [
            // 'mode'    => $mode==='local' ? 'sandbox' : 'live',
            'mode' => 'sandbox',
            'sandbox' => [
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'app_id' => $config['app_id'],

            ],
            'live' => [
                'client_id' => $mode === 'live' ? $config['client_id'] : '',
                'client_secret' => $mode === 'live' ? $config['client_secret'] : '',
                'app_id' => $mode === 'live' ? $config['app_id'] : '',
            ],
            'brand_name' => $config['brand_name'] ?? 'SAS',
            "payment_action" => "Sale",
            "currency" => "USD",
            "notify_url" => "",
            "locale" => "en_US",
            "validate_ssl" => false
        ];
    }
}
