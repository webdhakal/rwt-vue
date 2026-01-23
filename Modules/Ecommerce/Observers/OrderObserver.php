<?php

namespace Modules\Ecommerce\Observers;

use App\Mail\CreditInvoice;
use App\Mail\CreditInvoiceAdmin;
use App\Mail\DeliveryManAssignment;
use App\Mail\OrderDeliveryConfirmation;
use App\Mail\OrderReceiver;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\General\Entities\SiteSetting;
use Modules\General\Services\MailService;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        $mailData = [
            'creator'        => $order->orderUser,
            'company'        => $order->orderSite,
            'tax_percentage' => get_static_option('tax_percentage', 10),
            'order'          => $order,
            'url'            => frontUrl('orders/' . $order->uuid),
            'setting'        => SiteSetting::first()
        ];

        if (!request()->auth) {
            MailService::send(
                recipients: $order->orderUser->email,
                userMailableClass: OrderReceiver::class,
                data: $mailData,
            );
        }

        if (request()->auth && $order->orderSite) {
            MailService::send(
                recipients: $mailData['creator'],
                userMailableClass: CreditInvoice::class,
                data: $mailData,
                includeAdmin: true,
                adminMailableClass: CreditInvoiceAdmin::class
            );
        }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // Check if delivery man was assigned
        if ($order->isDirty('deliverable_id') && $order->deliverable_id) {
            $deliveryMan = $order->refresh()->deliverable;

            if ($deliveryMan && $deliveryMan->email) {
                $mailData = [
                    'deliveryMan'     => $deliveryMan,
                    'order'           => $order,
                    'url'             => route('admin.orders.show', $order->uuid),
                    'setting'         => SiteSetting::first()
                ];

                MailService::send(
                    recipients: $deliveryMan->email,
                    userMailableClass: DeliveryManAssignment::class,
                    data: $mailData,
                    queue: true
                );
            }
        }

        if (!$order->isDirty('status')) {
            return;
        }

        $newStatus = $order->status;

        if (!in_array($newStatus, OrderStatusEnum::cases())) {
            return;
        }

        // Send delivery confirmation email with invoice when order is delivered
        if ($newStatus === OrderStatusEnum::DELIVERED->value) {
            if ($order->orderUser && $order->orderUser->email) {
                try {
                    \Illuminate\Support\Facades\Mail::to($order->orderUser->email)
                        ->queue(new OrderDeliveryConfirmation($order));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to send delivery confirmation email', [
                        'order_id' => $order->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void {}

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void {}

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void {}
}
