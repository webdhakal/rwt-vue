<?php

namespace Modules\General\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\StripeClient;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Entities\StripePaymentIntent;
use Modules\Ecommerce\Enums\PaymentStatusEnum;

/**
 * StripePaymentIntentService
 * 
 * Handles creation, management, and confirmation of Stripe PaymentIntents.
 * Ensures backend is the source of truth for payment amounts.
 * Implements idempotent and retry-safe operations.
 */
class StripePaymentIntentService
{
    private StripeClient $stripe;
    private array $config;

    public function __construct(array $stripeConfig = null)
    {
        if ($stripeConfig === null) {
            // Fetch from database/cache
            $gatewayConfig = cache()->remember(
                'payment_gateway_stripe',
                3600,
                function () {
                    return \Modules\General\Entities\PaymentGateway::where('name', 'stripe')
                        ->where('status', true)
                        ->first();
                }
            );

            if (!$gatewayConfig) {
                throw new \Exception('Stripe gateway is not configured or inactive');
            }

            $this->config = $gatewayConfig->settings;
        } else {
            $this->config = $stripeConfig;
        }

        $this->stripe = new StripeClient($this->config['stripe_secret']);
    }

    /**
     * Create or retrieve a PaymentIntent for an order.
     * 
     * This is the primary method for initiating Stripe payments.
     * - Backend calculates and validates the amount
     * - PaymentIntent is created server-side
     * - client_secret is returned to frontend for card element
     * - Payment is confirmed only via webhook
     *
     * @param Order $order The order to create payment for
     * @param array $options Additional options (email, metadata, etc.)
     * @return array Contains client_secret, payment_intent_id, amount
     * @throws \Exception
     */
    public function createPaymentIntent(Order $order, array $options = []): array
    {
        try {
            // Validate order state
            if (!$order->id) {
                throw new \Exception('Order must be persisted before creating PaymentIntent');
            }

            // Backend is source of truth: calculate/validate amount
            $amountInCents = $this->convertToCents($order->grand_total);

            if ($amountInCents <= 0) {
                throw new \Exception('Order amount must be greater than 0');
            }

            // Check for existing pending payment intent (idempotency)
            $existingIntent = StripePaymentIntent::where('order_id', $order->id)
                ->where('webhook_confirmed', false)
                ->where('status', '!=', 'canceled')
                ->first();

            if ($existingIntent) {
                Log::info('Using existing PaymentIntent', [
                    'order_id' => $order->id,
                    'payment_intent_id' => $existingIntent->payment_intent_id,
                ]);

                return $this->formatPaymentIntentResponse($existingIntent);
            }

            // Generate idempotency key to ensure idempotent creation
            $idempotencyKey = $this->generateIdempotencyKey($order->id);

            // Create Stripe Customer if not exists
            $customerId = $this->getOrCreateCustomer(
                $options['email'] ?? $order->user?->email,
                $options['customer_name'] ?? $order->user?->name
            );

            // Create PaymentIntent with backend-validated amount
            $paymentIntent = $this->stripe->paymentIntents->create(
                [
                    'amount'            => $amountInCents,
                    'currency'          => $this->config['currency'] ?? 'usd',
                    'customer'          => $customerId,
                    'description'       => "Order #{$order->order_code}",
                    'metadata'          => [
                        'order_id'   => $order->id,
                        'order_uuid' => $order->uuid,
                        'order_code' => $order->order_code,
                    ],
                    'automatic_payment_methods' => [
                        'enabled' => true,
                    ],
                    // Do NOT confirm automatically - we want 3DS, SCA, etc. to work properly
                    'confirm'           => false,
                ],
                ['idempotency_key' => $idempotencyKey]
            );

            // Store PaymentIntent record for tracking and webhook confirmation
            $paymentIntentRecord = StripePaymentIntent::create([
                'uuid'               => Str::uuid(),
                'payment_intent_id'  => $paymentIntent->id,
                'customer_id'        => $customerId,
                'order_id'           => $order->id,
                'amount'             => $order->grand_total,
                'currency'           => $this->config['currency'] ?? 'usd',
                'status'             => $paymentIntent->status,
                'client_secret'      => $paymentIntent->client_secret,
                'idempotency_key'    => $idempotencyKey,
                'metadata'           => [
                    'created_at_timestamp' => now()->timestamp,
                ],
                'stripe_response'    => $paymentIntent->toArray(),
            ]);

            Log::info('PaymentIntent created successfully', [
                'order_id'           => $order->id,
                'payment_intent_id'  => $paymentIntent->id,
                'amount'             => $order->grand_total,
            ]);

            return $this->formatPaymentIntentResponse($paymentIntentRecord);
        } catch (\Exception $e) {
            Log::error('Failed to create PaymentIntent', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Confirm a PaymentIntent (called after payment method is attached on frontend)
     * 
     * @param StripePaymentIntent $paymentIntent
     * @param string $paymentMethodId The Stripe payment method ID from frontend
     * @return array
     */
    public function confirmPaymentIntent(StripePaymentIntent $paymentIntent, string $paymentMethodId): array
    {
        try {
            $confirmed = $this->stripe->paymentIntents->confirm(
                $paymentIntent->payment_intent_id,
                [
                    'payment_method'   => $paymentMethodId,
                    'return_url'       => $this->config['return_url'] ?? config('app.url'),
                ]
            );

            // Update record
            $paymentIntent->updateFromStripeResponse($confirmed->toArray());

            Log::info('PaymentIntent confirmed', [
                'payment_intent_id' => $paymentIntent->payment_intent_id,
                'status'            => $confirmed->status,
            ]);

            return $this->formatPaymentIntentResponse($paymentIntent);
        } catch (\Exception $e) {
            Log::error('Failed to confirm PaymentIntent', [
                'payment_intent_id' => $paymentIntent->payment_intent_id,
                'error'             => $e->getMessage(),
            ]);

            $paymentIntent->recordRetry($e->getMessage());

            throw $e;
        }
    }

    /**
     * Handle webhook event: payment_intent.succeeded
     * 
     * This is where the order is marked as PAID.
     * Amount is verified to prevent tampering.
     *
     * @param array $event Stripe webhook event data
     * @return bool
     */
    public function handlePaymentIntentSucceeded(array $event): bool
    {
        try {
            $stripePaymentIntent = $event['data']['object'];

            // Find our record
            $paymentIntent = StripePaymentIntent::where(
                'payment_intent_id',
                $stripePaymentIntent['id']
            )->firstOrFail();

            // Verify amount matches (prevent tampering)
            $expectedAmountCents = $this->convertToCents($paymentIntent->amount);
            $actualAmountCents = $stripePaymentIntent['amount'];

            if ($expectedAmountCents !== $actualAmountCents) {
                Log::error('Amount mismatch in payment_intent.succeeded webhook', [
                    'payment_intent_id'   => $paymentIntent->payment_intent_id,
                    'expected_amount'     => $expectedAmountCents,
                    'actual_amount'       => $actualAmountCents,
                ]);

                return false;
            }

            // Mark as webhook confirmed
            $chargeId = $stripePaymentIntent['charges']['data'][0]['id'] ?? null;
            $paymentIntent->markWebhookConfirmed($chargeId);

            // Update order payment status to COMPLETED
            $order = $paymentIntent->order;
            $order->update([
                'payment_status'     => PaymentStatusEnum::COMPLETED->value,
                'payment_method'     => 'stripe',
                'gateway_response'   => json_encode([
                    'stripe_payment_intent_id' => $paymentIntent->payment_intent_id,
                    'stripe_charge_id'         => $chargeId,
                    'webhook_event_id'         => $event['id'],
                    'webhook_received_at'      => now()->toIso8601String(),
                ]),
            ]);

            Log::info('Order marked as PAID via Stripe webhook', [
                'order_id'           => $order->id,
                'payment_intent_id'  => $paymentIntent->payment_intent_id,
                'charge_id'          => $chargeId,
            ]);

            // Optional: Dispatch event or send confirmation email
            // event(new OrderPaidEvent($order));

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to process payment_intent.succeeded webhook', [
                'error' => $e->getMessage(),
                'event' => $event['id'] ?? 'unknown',
            ]);

            return false;
        }
    }

    /**
     * Handle webhook event: payment_intent.payment_failed
     * 
     * @param array $event Stripe webhook event data
     * @return bool
     */
    public function handlePaymentIntentFailed(array $event): bool
    {
        try {
            $stripePaymentIntent = $event['data']['object'];

            $paymentIntent = StripePaymentIntent::where(
                'payment_intent_id',
                $stripePaymentIntent['id']
            )->firstOrFail();

            // Record failure
            $paymentIntent->recordRetry(
                $stripePaymentIntent['last_payment_error']['message'] ?? 'Unknown error',
                $stripePaymentIntent['last_payment_error'] ?? null
            );

            $paymentIntent->update([
                'status' => $stripePaymentIntent['status'],
            ]);

            Log::warning('Payment failed via webhook', [
                'payment_intent_id' => $paymentIntent->payment_intent_id,
                'error'             => $stripePaymentIntent['last_payment_error']['message'] ?? 'Unknown',
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to process payment_intent.payment_failed webhook', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Retry payment for stuck/processing intents
     * 
     * @param StripePaymentIntent $paymentIntent
     * @return array|null
     */
    public function retryPayment(StripePaymentIntent $paymentIntent): ?array
    {
        try {
            if ($paymentIntent->retry_count >= 3) {
                Log::warning('Payment retry limit exceeded', [
                    'payment_intent_id' => $paymentIntent->payment_intent_id,
                    'retry_count'       => $paymentIntent->retry_count,
                ]);

                return null;
            }

            // Retrieve latest status from Stripe
            $intent = $this->stripe->paymentIntents->retrieve($paymentIntent->payment_intent_id);

            $paymentIntent->updateFromStripeResponse($intent->toArray());

            if ($intent->status === 'succeeded') {
                // Already succeeded, trigger webhook handling
                return $this->handlePaymentIntentSucceeded([
                    'data' => ['object' => $intent->toArray()],
                    'id'   => $paymentIntent->payment_intent_id,
                ]) ? $this->formatPaymentIntentResponse($paymentIntent) : null;
            }

            return $this->formatPaymentIntentResponse($paymentIntent);
        } catch (\Exception $e) {
            Log::error('Payment retry failed', [
                'payment_intent_id' => $paymentIntent->payment_intent_id,
                'error'             => $e->getMessage(),
            ]);

            $paymentIntent->recordRetry($e->getMessage());

            return null;
        }
    }

    /**
     * Helper: Get or create Stripe customer
     */
    private function getOrCreateCustomer(string $email = null, string $name = null): string
    {
        try {
            // Search for existing customer by email
            if ($email) {
                $customers = $this->stripe->customers->all(['email' => $email, 'limit' => 1]);
                if (!empty($customers->data)) {
                    return $customers->data[0]->id;
                }
            }

            // Create new customer
            $customer = $this->stripe->customers->create([
                'email' => $email,
                'name'  => $name,
            ]);

            return $customer->id;
        } catch (\Exception $e) {
            Log::error('Failed to get/create Stripe customer', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Helper: Convert amount to cents (for Stripe API)
     */
    private function convertToCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Helper: Generate idempotency key based on order
     */
    private function generateIdempotencyKey(int $orderId): string
    {
        return "order_{$orderId}_" . Str::random(16);
    }

    /**
     * Helper: Format PaymentIntent response for frontend
     */
    private function formatPaymentIntentResponse(StripePaymentIntent $paymentIntent): array
    {
        return [
            'id'              => $paymentIntent->payment_intent_id,
            'client_secret'   => $paymentIntent->client_secret,
            'status'          => $paymentIntent->status,
            'amount'          => $paymentIntent->amount,
            'currency'        => $paymentIntent->currency,
            'requires_action' => in_array($paymentIntent->status, ['requires_action', 'requires_payment_method']),
        ];
    }
}
