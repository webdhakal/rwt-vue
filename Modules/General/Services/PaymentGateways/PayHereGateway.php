<?php

namespace Modules\General\Services\PaymentGateways;

use Modules\General\Services\PaymentGateways\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

class PayHereGateway implements PaymentGatewayInterface
{
    protected $merchantId;
    protected $secret;
    protected $baseUrl = 'https://sandbox.payhere.lk/api'; // Use live URL in production

    public function initialize(array $config): self
    {
        $settings = get_payment_settings('payhere');
        $this->merchantId = $settings['merchant_id'];
        $this->secret = $settings['secret'];
        return $this;
    }

    public function processPayment(float $amount, array $options): array
    {
        $response = Http::post("{$this->baseUrl}/payment", [
            'merchant_id' => $this->merchantId,
            'amount' => $amount,
            'currency' => $options['currency'] ?? 'LKR',
            'order_id' => $options['order_id'],
            'return_url' => $options['return_url'],
            'notify_url' => $options['notify_url'],
        ])->json();

        return $this->normalizeResponse($response);
    }

    public function refund(string $transactionId, float $amount): array
    {
        // PayHere refund logic (example)
        return ['status' => 'success', 'transaction_id' => $transactionId];
    }

    public function getTransactionStatus(string $transactionId): array
    {
        $response = Http::get("{$this->baseUrl}/status/{$transactionId}", [
            'merchant_id' => $this->merchantId,
        ])->json();

        return $this->normalizeResponse($response);
    }

    protected function normalizeResponse(array $response): array
    {
        // Normalize PayHere response to a standard format
        return [
            'status' => $response['status'] ?? 'unknown',
            'transaction_id' => $response['payment_id'] ?? null,
            'message' => $response['msg'] ?? 'No message',
        ];
    }
}
