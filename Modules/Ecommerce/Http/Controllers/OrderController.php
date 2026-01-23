<?php

namespace Modules\Ecommerce\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Modules\Admin\Entities\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Entities\Order;
use App\Base\BaseController as Controller;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\General\Services\PaymentService;
use Modules\Ecommerce\Enums\PaymentStatusEnum;
use Modules\Ecommerce\Http\Requests\OrderRequest;
use Modules\Ecommerce\Transformers\OrderResource;
use Modules\General\Services\OrderPaymentService;
use Modules\Ecommerce\Entities\StripePaymentIntent;
use Modules\Ecommerce\Transformers\OrderCollection;
use Modules\General\Services\StripePaymentIntentService;
use Modules\Ecommerce\Interfaces\OrderRepositoryInterface;

class OrderController extends Controller
{
    public function __construct(protected OrderRepositoryInterface $orderRepository) {}

    public function index()
    {
        $orders = $this->orderRepository->all(['orderable', 'user']);

        $payload = new OrderCollection($orders);
        $orderStatusOptions = makeEnumOptions(OrderStatusEnum::class);
        $deliveryMethodEnums = makeEnumOptions(\Modules\Ecommerce\Enums\DeliveryMethodEnum::class);
        $deliveryMans = User::role('delivery_man')->get(['uuid', 'name']);

        $this->setCompact([
            'filters' => request()->only(['search', 'status', 'delivery_method', 'period']),
            'order_statuses' => $orderStatusOptions,
            'delivery_methods' => $deliveryMethodEnums,
            'delivery_mans'  => $deliveryMans,
        ]);

        $this->setView('Backend/Order/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $order = $this->orderRepository->findOne($id);
        $payload = new OrderResource($order);

        return $this->editResponse($payload);
    }

    public function store(OrderRequest $request)
    {
        try {
            DB::beginTransaction();

            // Create order with PENDING payment status initially
            $order = $this->orderRepository->store($request);

            // If paying with credit or amount is 0, skip payment gateway
            if ($request->payment_method === 'credit' || (float)$request->grand_total <= 0) {
                DB::commit();
                $payload = new OrderResource($order);
                return $this->createdResponse($payload);
            }

            // For Stripe: Create PaymentIntent server-side
            if ($request->payment_method === 'stripe') {
                try {
                    $paymentService = new StripePaymentIntentService();

                    $paymentIntentResponse = $paymentService->createPaymentIntent(
                        $order,
                        [
                            'email' => $request->email ?? $order->user?->email,
                            'customer_name' => $request->name ?? $order->user?->name,
                        ]
                    );

                    DB::commit();

                    // Return order with PaymentIntent details
                    // Frontend will use client_secret to complete the payment
                    $payload = new OrderResource($order);

                    return $this->successResponse([
                        'order'                => $payload,
                        'payment_intent'       => [
                            'client_secret'  => $paymentIntentResponse['client_secret'],
                            'payment_intent_id' => $paymentIntentResponse['id'],
                            'amount'         => $paymentIntentResponse['amount'],
                            'currency'       => $paymentIntentResponse['currency'],
                            'status'         => $paymentIntentResponse['status'],
                        ],
                        'message'              => 'Order created. Please complete the payment on the frontend.',
                    ]);
                } catch (\Exception $e) {
                    DB::rollBack();

                    Log::error('Stripe PaymentIntent creation failed', [
                        'order_id' => $order->id,
                        'error'    => $e->getMessage(),
                    ]);

                    // Order was created but payment failed
                    // Frontend should prompt retry
                    return $this->customErrorResponse(
                        'Payment initialization failed: ' . $e->getMessage(),
                        400
                    );
                }
            }

            // Other payment gateways
            DB::commit();
            $payload = new OrderResource($order);
            return $this->createdResponse($payload);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Order creation failed', [
                'message' => $e->getMessage(),
            ]);

            return $this->customErrorResponse('Order creation failed: ' . $e->getMessage(), 400);
        }
    }

    public function show($uuid)
    {
        $order = $this->orderRepository->findByUuid($uuid);
        if (! $order) {
            return $this->notFoundResponse(__('Order not found'));
        }

        $payload = new OrderResource($order);

        $this->setView('Backend/Order/Show');

        return $this->showResponse($payload);
    }

    /**
     * Confirm Stripe payment after card details are collected on frontend
     * 
     * Endpoint: POST /api/orders/{order_uuid}/confirm-stripe-payment
     * 
     * Frontend calls this after collecting card details with Stripe Elements.
     * This endpoint confirms the PaymentIntent with the payment method.
     * The actual payment confirmation happens via webhook.
     *
     * @param Request $request Must contain: payment_method_id
     * @param string $orderUuid The order UUID
     * @return \Illuminate\Http\JsonResponse
     */
    public function confirmStripePayment(Request $request, string $orderUuid)
    {
        try {
            $order = Order::where('uuid', $orderUuid)->firstOrFail();

            // Validate request
            $validated = $request->validate([
                'payment_method_id' => 'required|string',
            ]);

            // Find PaymentIntent for this order
            $paymentIntent = StripePaymentIntent::where('order_id', $order->id)
                ->where('webhook_confirmed', false)
                ->where('status', '!=', 'canceled')
                ->latest()
                ->firstOrFail();

            try {
                $paymentService = new StripePaymentIntentService();

                // Confirm the PaymentIntent with the payment method from frontend
                $response = $paymentService->confirmPaymentIntent(
                    $paymentIntent,
                    $validated['payment_method_id']
                );

                return $this->successResponse([
                    'payment_intent' => $response,
                    'message'        => 'Payment processing. Please wait for confirmation.',
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to confirm PaymentIntent', [
                    'order_id'           => $order->id,
                    'payment_intent_id'  => $paymentIntent->payment_intent_id,
                    'error'              => $e->getMessage(),
                ]);

                return $this->customErrorResponse(
                    'Payment confirmation failed: ' . $e->getMessage(),
                    400
                );
            }
        } catch (\Exception $e) {
            Log::error('Confirm stripe payment error', [
                'order_uuid' => $orderUuid,
                'error'      => $e->getMessage(),
            ]);

            return $this->customErrorResponse('Payment confirmation failed: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Get payment status for an order (useful for polling the frontend)
     * 
     * Endpoint: GET /api/orders/{order_uuid}/payment-status
     * 
     * Frontend can poll this to check if payment has been confirmed via webhook.
     *
     * @param string $orderUuid
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentStatus(string $orderUuid)
    {
        try {
            $order = Order::where('uuid', $orderUuid)->firstOrFail();

            $paymentIntent = StripePaymentIntent::where('order_id', $order->id)
                ->latest()
                ->first();

            return $this->successResponse([
                'order_uuid'         => $order->uuid,
                'payment_status'     => $order->payment_status,
                'payment_method'     => $order->payment_method,
                'payment_intent'     => $paymentIntent ? [
                    'id'                => $paymentIntent->payment_intent_id,
                    'status'            => $paymentIntent->status,
                    'webhook_confirmed' => $paymentIntent->webhook_confirmed,
                    'amount'            => $paymentIntent->amount,
                ] : null,
                'is_paid'            => $order->payment_status === PaymentStatusEnum::COMPLETED->value,
            ]);
        } catch (\Exception $e) {
            return $this->customErrorResponse('Failed to get payment status', 400);
        }
    }

    public function trackOrders(Request $request)
    {
        // get track_code as email or order code
        $track_code = $request->string('track_code');

        // check if type email then search by email else by code
        if (filter_var($track_code, FILTER_VALIDATE_EMAIL)) {
            $order   = $this->orderRepository->findByUserEmail($track_code);
        } else {
            $order   = $this->orderRepository->findByOrderCode($track_code);
        }

        if ($order->isEmpty()) {
            return $this->notFoundResponse();
        }

        $payload = OrderResource::collection($order);

        return $this->showResponse($payload);
    }

    public function update(OrderRequest $request, $uuid)
    {
        $order = $this->orderRepository->update($request, $uuid);
        $payload = new OrderResource($order);

        return $this->updatedResponse($payload);
    }

    public function completeDelivery(Request $request, $orderUuid)
    {
        try {
            $order = $this->orderRepository->findByUuid($orderUuid);

            if (in_array($order->status, OrderStatusEnum::afterShip())) {
                return $this->customErrorResponse('Order is not deliverable.', 400);
            }

            $photos = $request->input('photos', []);
            $signature = $request->input('signature', null);

            // Handle uploaded files
            if ($photos) {
                $files = is_array($photos) ? $photos : [$photos];
                foreach ($files as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $order->addMedia($file)
                            ->usingFileName($file->getClientOriginalName())
                            ->toMediaCollection('delivery_photos');
                    }
                }
            }

            if ($signature && $signature instanceof \Illuminate\Http\UploadedFile) {
                $order->addMedia($signature)
                    ->usingFileName($signature->getClientOriginalName())
                    ->toMediaCollection('delivery_signatures');
            }

            $order->update([
                'status' => OrderStatusEnum::DELIVERED->value,
                'custom_fields' => [
                    ...($order->custom_fields ?? []),
                    'delivery_through' => $request->input('delivery_method', ''),
                    'recipient_name' => $request->input('recipient_name', ''),
                    'remarks' => $request->input('remarks', ''),
                    'delivered_at' => now()->toDateTimeString(),
                    'delivered_by' => $request->auth->id,
                ],
            ]);

            $payload = new OrderResource($order);

            $this->setMessage(__('Order marked as delivered successfully.'));
            return $this->successResponse($payload);
        } catch (\Exception $e) {
            Log::error("Complete Delivery Error: {$e->getMessage()}");
            return $this->customErrorResponse('Failed to mark order as delivered.', 400);
        }
    }

    public function destroy($uuid)
    {
        $this->orderRepository->destroy($uuid);

        $this->setMessage(__('Order Delete Success...'));
        return $this->deletedResponse();
    }


    public function paymentSuccess(Request $request, $order_uuid, $gateway)
    {
        try {
            $order = Order::where('uuid', $order_uuid)->firstOrFail();
            $paymentService = new PaymentService($gateway);

            $status = $paymentService->checkStatus(
                $request->input('token')
                    ?? $order->transaction_id
            );

            $order->update([
                'payment_status'           => $this->mapPaymentStatus($status['status']),
                'payment_gateway_response' => json_encode($status)
            ]);

            $payload = OrderResource::make($order);

            $this->setMessage('Payment successful! Your appointment is confirmed.');
            return $this->successResponse($payload);
        } catch (\Exception $e) {
            Log::error("Payment Success Error: {$e->getMessage()}");
            return $this->customErrorResponse('Payment failed! Please try again.', 301);
        }
    }

    private function mapPaymentStatus(string $gatewayStatus): string
    {
        return match (strtoupper($gatewayStatus)) {
            'COMPLETED', 'SUCCEEDED' => PaymentStatusEnum::COMPLETED->value,
            'PENDING', 'PROCESSING' => PaymentStatusEnum::PENDING->value,
            default => PaymentStatusEnum::FAILED->value
        };
    }
}
