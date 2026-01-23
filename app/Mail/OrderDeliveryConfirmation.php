<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Ecommerce\Entities\Order;

class OrderDeliveryConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Order $order;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order Delivered - Invoice #' . $this->order->invoice_number,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.order-delivery-confirmation',
            with: [
                'order' => $this->order,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        try {
            // Try to attach PDF invoice if dompdf is installed
            if (class_exists('\Barryvdh\DomPDF\Facade\Pdf')) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                    'mail.delivery-invoice',
                    [
                        'order' => $this->order,
                        'setting' => \Modules\General\Entities\SiteSetting::first(),
                    ]
                )->output();

                return [
                    \Illuminate\Mail\Mailables\Attachment::fromData(
                        fn() => $pdf,
                        'Invoice_' . $this->order->order_code . '.pdf'
                    )->withMime('application/pdf'),
                ];
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to attach invoice PDF', [
                'order_id' => $this->order->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }
}
