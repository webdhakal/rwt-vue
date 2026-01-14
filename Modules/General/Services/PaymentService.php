<?php

namespace Modules\General\Services;

use Illuminate\Support\Facades\Log;
use Modules\General\Entities\PaymentGateway;
use InvalidArgumentException;

class PaymentService
{
    protected $gateway;

    protected $gateways = [
        'stripe' => \Modules\General\Services\PaymentGateways\StripeGateway::class,
        'paypal' => \Modules\General\Services\PaymentGateways\PayPalGateway::class,
    ];

    public function __construct(string $gatewayName)
    {
        $this->setGateway($gatewayName);
    }

    public function setGateway(string $gatewayName): self
    {
        // Check if the gateway is supported
        if (!array_key_exists($gatewayName, $this->gateways)) {
            throw new InvalidArgumentException("Payment gateway '{$gatewayName}' is not supported.");
        }

        // Fetch gateway config from cache or database
        $gatewayConfig = cache()->remember(
            "payment_gateway_{$gatewayName}",
            3600, // Cache for 1 hour
            function () use ($gatewayName) {
                return PaymentGateway::where('name', $gatewayName)
                    ->where('status', true)
                    ->first();
            }
        );

        // Throw exception if gateway is not found or inactive
        if (!$gatewayConfig) {
            throw new InvalidArgumentException("Payment gateway '{$gatewayName}' is either inactive or not found in the database.");
        }

        // Initialize the gateway
        $gatewayClass = $this->gateways[$gatewayName];

        $this->gateway = (new $gatewayClass())->initialize($gatewayConfig->settings);

        return $this;
    }

    public function process(float $amount, array $options): array
    {
        try {
            Log::info("Processing payment via " . get_class($this->gateway), [
                'amount' => $amount,
                'options' => $options,
            ]);
            return $this->gateway->processPayment($amount, $options);
        } catch (\Exception $e) {
            Log::error("Payment processing failed: {$e->getMessage()}", [
                'gateway' => get_class($this->gateway),
                'amount' => $amount,
            ]);
            throw new InvalidArgumentException("Payment processing failed: {$e->getMessage()}");
        }
    }

    public function refund(string $transactionId, float $amount): array
    {
        try {
            Log::info("Processing refund via " . get_class($this->gateway), [
                'transaction_id' => $transactionId,
                'amount' => $amount,
            ]);
            return $this->gateway->refund($transactionId, $amount);
        } catch (\Exception $e) {
            Log::error("Refund processing failed: {$e->getMessage()}", [
                'gateway' => $this->gateway::class,
                'transaction_id' => $transactionId,
            ]);
            throw new InvalidArgumentException("Refund processing failed: {$e->getMessage()}");
        }
    }

    public function checkStatus(string $transactionId): array
    {
        try {
            Log::info("Checking transaction status via " . get_class($this->gateway), [
                'transaction_id' => $transactionId,
            ]);
            return $this->gateway->getTransactionStatus($transactionId);
        } catch (\Exception $e) {
            Log::error("Status check failed: {$e->getMessage()}", [
                'gateway' => $this->gateway::class,
                'transaction_id' => $transactionId,
            ]);
            throw new InvalidArgumentException("Status check failed: {$e->getMessage()}");
        }
    }

    public static function getActiveGateways(): array
    {
        return cache()->remember('active_payment_gateways', 3600, function () {
            return PaymentGateway::where('status', true)
                ->pluck('settings', 'name')
                ->toArray();
        });
    }
}
