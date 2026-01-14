<?php

namespace Modules\General\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use Modules\General\Services\StripePaymentIntentService;
use Modules\Ecommerce\Entities\StripePaymentIntent;
use App\Base\BaseController as Controller;

/**
 * StripeWebhookController
 * 
 * Handles Stripe webhook events with signature validation.
 * Ensures PCI compliance by processing only verified webhooks.
 * Prevents replay attacks and handles retries gracefully.
 */
class StripeWebhookController extends Controller
{
    private StripePaymentIntentService $paymentService;

    public function __construct()
    {
        $this->paymentService = new StripePaymentIntentService();
    }

    /**
     * Handle Stripe webhook events
     * 
     * Stripe webhook endpoint that receives and processes payment events.
     * This is where orders are confirmed as PAID.
     * 
     * Security:
     * - Validates webhook signature (prevents spoofed webhooks)
     * - Only processes known event types
     * - Idempotent: safely handles duplicate events
     * - Logs all events for audit trail
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function handle(Request $request)
    {
        try {
            // Get raw request body and signature
            $payload = $request->getContent();
            $signature = $request->header('Stripe-Signature');

            if (!$signature) {
                Log::warning('Stripe webhook received without signature');
                return response()->json(['error' => 'Missing signature'], 400);
            }

            // Validate webhook signature
            $event = $this->validateWebhookSignature($payload, $signature);

            if (!$event) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            // Log webhook event
            Log::info('Stripe webhook received', [
                'event_id'   => $event['id'],
                'event_type' => $event['type'],
            ]);

            // Handle different event types
            $handled = false;

            switch ($event['type']) {
                case 'payment_intent.succeeded':
                    $handled = $this->paymentService->handlePaymentIntentSucceeded($event);
                    break;

                case 'payment_intent.payment_failed':
                    $handled = $this->paymentService->handlePaymentIntentFailed($event);
                    break;

                case 'charge.captured':
                    // Additional event for multi-step captures (if needed)
                    Log::info('Charge captured', [
                        'charge_id' => $event['data']['object']['id'] ?? null,
                    ]);
                    $handled = true;
                    break;

                case 'charge.refunded':
                    // Handle refunds if needed
                    Log::info('Charge refunded', [
                        'charge_id' => $event['data']['object']['id'] ?? null,
                    ]);
                    $handled = true;
                    break;

                default:
                    Log::debug('Unhandled webhook event type', [
                        'event_type' => $event['type'],
                        'event_id'   => $event['id'],
                    ]);
                    $handled = true; // Still return 200 to acknowledge receipt
            }

            if ($handled) {
                return response()->json(['success' => true, 'event_id' => $event['id']]);
            } else {
                Log::error('Failed to handle webhook event', [
                    'event_id'   => $event['id'],
                    'event_type' => $event['type'],
                ]);

                // Still return 200 to avoid Stripe retries, but log for manual investigation
                return response()->json(['success' => false, 'event_id' => $event['id']]);
            }
        } catch (\Exception $e) {
            Log::error('Webhook processing error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return 500 to signal Stripe to retry
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Get webhook status/health (optional monitoring endpoint)
     * 
     * @return \Illuminate\Http\Response
     */
    public function health()
    {
        try {
            $recentEvents = StripePaymentIntent::where('webhook_confirmed', false)
                ->where('status', 'succeeded')
                ->where('created_at', '>', now()->subHours(24))
                ->count();

            return response()->json([
                'status'                      => 'ok',
                'pending_webhook_confirmations' => $recentEvents,
                'timestamp'                   => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'error'  => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate Stripe webhook signature
     * 
     * Prevents spoofed webhooks by verifying the signature
     * using the webhook secret from Stripe dashboard.
     *
     * @param string $payload Raw request body
     * @param string $signature Stripe-Signature header
     * @return array|null The decoded event or null if invalid
     */
    private function validateWebhookSignature(string $payload, string $signature): ?array
    {
        try {
            // Get webhook secret from config
            $webhookSecret = config('services.stripe.webhook_secret')
                ?? env('STRIPE_WEBHOOK_SECRET');

            if (!$webhookSecret) {
                Log::error('Stripe webhook secret not configured');
                return null;
            }

            // Validate signature and get event
            $event = Webhook::constructEvent($payload, $signature, $webhookSecret);

            return $event->toArray();
        } catch (SignatureVerificationException $e) {
            Log::warning('Invalid Stripe webhook signature', [
                'error' => $e->getMessage(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Webhook signature validation error', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Retry processing stuck payments (background job trigger)
     * 
     * Can be called manually or via scheduler to retry stuck payments.
     * Only retries if:
     * - Status is 'processing'
     * - Retry count < 3
     * - Last retry was > 5 minutes ago
     *
     * @return \Illuminate\Http\Response
     */
    public function retryStuckPayments()
    {
        try {
            $stuck = StripePaymentIntent::retryable()->get();

            if ($stuck->isEmpty()) {
                return response()->json(['message' => 'No stuck payments to retry']);
            }

            $results = [];

            foreach ($stuck as $payment) {
                try {
                    $result = $this->paymentService->retryPayment($payment);
                    $results[] = [
                        'payment_intent_id' => $payment->payment_intent_id,
                        'status'            => $payment->status,
                        'success'           => $result !== null,
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'payment_intent_id' => $payment->payment_intent_id,
                        'error'             => $e->getMessage(),
                        'success'           => false,
                    ];
                }
            }

            return response()->json([
                'retried_count' => count($stuck),
                'results'       => $results,
            ]);
        } catch (\Exception $e) {
            Log::error('Retry stuck payments failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
