<?php

namespace App\Services;

use Modules\Ecommerce\Entities\Order;

class InvoicePdfService
{
    /**
     * Generate PDF invoice as a stream/string
     * This method renders the invoice view and converts it to PDF
     */
    public static function generateInvoicePdf(Order $order): string
    {
        try {
            // If dompdf is installed, use it
            if (class_exists('\Barryvdh\DomPDF\Facade\Pdf')) {
                return \Barryvdh\DomPDF\Facade\Pdf::loadView(
                    'mail.delivery-invoice',
                    [
                        'order' => $order,
                        'setting' => \Modules\General\Entities\SiteSetting::first(),
                    ]
                )
                    ->download($order->order_code . '_invoice.pdf')
                    ->getOriginalContent();
            }

            // Fallback: Return HTML for further processing
            return view('mail.delivery-invoice', [
                'order' => $order,
                'setting' => \Modules\General\Entities\SiteSetting::first(),
            ])->render();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Invoice PDF generation error', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get invoice filename
     */
    public static function getInvoiceFilename(Order $order): string
    {
        return $order->order_code . '_invoice_' . date('Y-m-d') . '.pdf';
    }
}
