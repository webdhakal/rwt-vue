<?php

namespace Modules\General\Services\PaymentGateways;

use Stripe\StripeClient;
use Stripe\PaymentIntent;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Modules\General\Services\PaymentGateways\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Log;

/**
 * StripeGateway - Legacy support for old payment flow
 * 
 * NOTE: For new implementations, use StripePaymentIntentService instead.
 * This class is maintained for backward compatibility only.
 * 
 * The new PaymentIntent flow is better because:
 * - Payment confirmation happens via webhook (not immediately)
 * - Supports 3D Secure, SCA, and modern authentication
 * - Better for handling payment retries and edge cases
 * - Server is true source of truth for amounts
 */
class StripeGateway implements PaymentGatewayInterface
{
    private $stripe;
    private $config;

    public function initialize(array $config): self
    {
        $this->config = $config;
        $this->stripe = new StripeClient($config['stripe_secret']);
        return $this;
    }

    public function processPayment(float $amount, array $options): array
    {
        try {
            // Create or retrieve customer
            $customer = $this->stripe->customers->create([
                'email' => $options['email'] ?? null,
            ]);

            // Handle payment method or token
            $paymentMethodId = $options['payment_method_id'] ?? null;
            if (!empty($paymentMethodId) && str_starts_with($paymentMethodId, 'tok_')) {
                // Convert token to PaymentMethod
                $paymentMethod = $this->stripe->paymentMethods->create([
                    'type' => 'card',
                    'card' => [
                        'token' => $paymentMethodId,
                    ],
                ]);
                $paymentMethodId = $paymentMethod->id;
                Log::info("Converted Stripe token to PaymentMethod", [
                    'token' => $options['payment_method_id'],
                    'payment_method_id' => $paymentMethodId,
                ]);

                // Attach the PaymentMethod to the customer
                $this->stripe->paymentMethods->attach(
                    $paymentMethodId,
                    ['customer' => $customer->id]
                );
            } elseif (!empty($paymentMethodId)) {
                // Attach existing PaymentMethod to customer
                $this->stripe->paymentMethods->attach(
                    $paymentMethodId,
                    ['customer' => $customer->id]
                );
            }

            // Create Payment Intent
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount'                    => $this->convertToCents($amount),
                'currency'                  => $this->config['currency'] ?? 'usd',
                'customer'                  => $customer->id,
                'payment_method'            => $paymentMethodId,
                'confirm'                   => true,
                'description'               => $options['description'] ?? 'Appointment Payment',
                'metadata'                  => ['order_uuid' => $options['order_uuid']],
                'return_url'                => $options['return_url'],
                'automatic_payment_methods' => [
                    'enabled'         => true,
                    'allow_redirects' => 'never'
                ]
            ]);

            return [
                'id'              => $paymentIntent->id,
                'client_secret'   => $paymentIntent->client_secret,
                'status'          => $paymentIntent->status,
                'requires_action' => $paymentIntent->status === 'requires_action',
                'redirect_url'    => $paymentIntent->next_action?->redirect_to_url?->url ?? null,
                'amount'          => $paymentIntent->amount / 100,
                'currency'        => $paymentIntent->currency,
            ];
        } catch (\Stripe\Exception\CardException $e) {
            Log::error('Stripe Card Error: ' . $e->getMessage(), ['code' => $e->getCode()]);
            throw new \Exception('Payment declined: ' . $e->getMessage());
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            Log::error('Stripe Invalid Request: ' . $e->getMessage());
            throw new \Exception('Invalid payment request: ' . $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Stripe General Error: ' . $e->getMessage());
            throw new \Exception('Payment processing failed: ' . $e->getMessage());
        }
    }

    private function convertToCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    public function refund(string $transactionId, float $amount): array
    {
        try {
            $refund = $this->stripe->refunds->create([
                'payment_intent' => $transactionId,
                'amount' => $this->convertToCents($amount),
            ]);

            return [
                'id' => $refund->id,
                'status' => $refund->status,
                'amount' => $refund->amount / 100,
            ];
        } catch (\Exception $e) {
            Log::error("Stripe Refund Error: {$e->getMessage()}");
            throw new \Exception("Failed to process refund: {$e->getMessage()}");
        }
    }

    public function getTransactionStatus(string $transactionId): array
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->retrieve($transactionId);

            // Map Stripe statuses to match mapPaymentStatus
            $status = match ($paymentIntent->status) {
                'succeeded' => 'SUCCEEDED',
                'processing' => 'PROCESSING',
                'requires_payment_method', 'requires_confirmation', 'requires_action' => 'PENDING',
                'canceled' => 'CANCELED',
                default => 'FAILED',
            };

            return [
                'status'     => $status,
                'amount'     => $paymentIntent->amount / 100,
                'currency'   => $paymentIntent->currency,
                'created_at' => date('Y-m-d H:i:s', $paymentIntent->created),
            ];
        } catch (\Exception $e) {
            Log::error("Stripe Status Check Error: {$e->getMessage()}");
            throw new \Exception("Failed to retrieve transaction status: {$e->getMessage()}");
        }
    }

    public function cancelPayment(string $transactionId): array
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->cancel($transactionId);

            return [
                'id' => $paymentIntent->id,
                'status' => 'CANCELED',
                'amount' => $paymentIntent->amount / 100,
            ];
        } catch (\Exception $e) {
            Log::error("Stripe Cancellation Error: {$e->getMessage()}");
            throw new \Exception("Failed to cancel payment: {$e->getMessage()}");
        }
    }

    public function validateWebhook(string $payload, string $signature): bool
    {
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $this->config['webhook_secret']
            );
            return true;
        } catch (SignatureVerificationException $e) {
            Log::error("Stripe Webhook Validation Error: {$e->getMessage()}");
            return false;
        }
    }
}
