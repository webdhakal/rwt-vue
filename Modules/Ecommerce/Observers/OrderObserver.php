<?php

namespace Modules\Ecommerce\Observers;

use App\Mail\CreditInvoice;
use App\Mail\CreditInvoiceAdmin;
use App\Mail\OrderAdmin;
use App\Mail\OrderReceiver;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\General\Entities\SiteSetting;
use Modules\General\Jobs\SendFirebaseNotificationJob;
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
            'company'        => $order->orderUser?->companies?->first(),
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

        if (request()->auth) {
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
        if (!$order->isDirty('status')) {
            return;
        }

        $newStatus = $order->status;

        if (!in_array($newStatus, OrderStatusEnum::cases())) {
            return;
        }

        $mailData = [
            'creator' => $order->orderUser,
            'order'   => $order
        ];

        // MailService::send(
        //     recipients: $mailData['creator'],
        //     userMailableClass: OrderReceiver::class,
        //     data: $mailData,
        //     queue: true,
        //     includeAdmin: true,
        //     adminMailableClass: OrderAdmin::class
        // );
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
