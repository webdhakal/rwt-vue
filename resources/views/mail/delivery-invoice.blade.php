<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $order->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 20px;
        }

        .company-info h1 {
            font-size: 28px;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .company-info p {
            font-size: 13px;
            color: #6b7280;
        }

        .invoice-details {
            text-align: right;
        }

        .invoice-details h2 {
            font-size: 32px;
            color: #d1d5db;
            font-weight: normal;
            margin-bottom: 10px;
        }

        .invoice-details table {
            width: auto;
            margin-left: auto;
            font-size: 13px;
        }

        .invoice-details td {
            padding: 4px 0;
            text-align: right;
        }

        .invoice-details td:first-child {
            color: #6b7280;
            font-weight: 500;
            padding-right: 15px;
            text-align: left;
        }

        .invoice-details td:last-child {
            color: #1f2937;
            font-weight: 600;
        }

        .addresses {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .address-block h3 {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .address-block p {
            font-size: 13px;
            color: #1f2937;
            line-height: 1.8;
        }

        table.items {
            width: 100%;
            margin-bottom: 30px;
            border-collapse: collapse;
        }

        table.items thead {
            background-color: #f9fafb;
            border-top: 2px solid #e5e7eb;
            border-bottom: 2px solid #e5e7eb;
        }

        table.items th {
            padding: 12px;
            text-align: left;
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        table.items th:last-child {
            text-align: right;
        }

        table.items td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
            color: #1f2937;
        }

        table.items td:last-child {
            text-align: right;
            font-weight: 600;
        }

        table.items tbody tr:last-child td {
            border-bottom: 2px solid #e5e7eb;
        }

        .summary {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 40px;
        }

        .summary-table {
            width: 100%;
            max-width: 350px;
            border-collapse: collapse;
        }

        .summary-table tr td {
            padding: 8px 0;
            font-size: 13px;
            color: #1f2937;
        }

        .summary-table tr td:first-child {
            color: #6b7280;
        }

        .summary-table tr td:last-child {
            text-align: right;
        }

        .summary-table tr.total td {
            padding: 12px 0;
            border-top: 2px solid #e5e7eb;
            border-bottom: 2px solid #e5e7eb;
            font-size: 15px;
            font-weight: 700;
        }

        .summary-table tr.total td:first-child {
            color: #1f2937;
        }

        .notes {
            background-color: #f9fafb;
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 30px;
            font-size: 13px;
            color: #1f2937;
        }

        .notes h4 {
            margin-bottom: 8px;
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #6b7280;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <header>
            <div class="company-info">
                <h1>{{ config('app.name') }}</h1>
                @if($setting)
                    <p>{{ $setting->address ?? 'Business Address' }}</p>
                    @if($setting->email)
                        <p>{{ $setting->email->support ?? config('mail.from.address') }}</p>
                    @endif
                @endif
            </div>

            <div class="invoice-details">
                <h2>INVOICE</h2>
                <table>
                    <tr>
                        <td>Invoice #:</td>
                        <td>{{ $order->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td>Order #:</td>
                        <td>{{ $order->order_code }}</td>
                    </tr>
                    <tr>
                        <td>Date:</td>
                        <td>{{ $order->created_at->format('M d, Y') }}</td>
                    </tr>
                    <tr>
                        <td>Delivered:</td>
                        <td>{{ $order->updated_at->format('M d, Y') }}</td>
                    </tr>
                </table>
            </div>
        </header>

        <!-- Addresses -->
        <div class="addresses">
            <div class="address-block">
                <h3>Bill To</h3>
                <p>
                    <strong>{{ $order->orderUser->name }}</strong><br>
                    {{ $order->orderUser->email }}<br>
                    @if($order->orderUser->phone)
                        {{ $order->orderUser->phone }}<br>
                    @endif
                </p>
            </div>

            <div class="address-block">
                <h3>Deliver To</h3>
                <p>
                    @if($order->orderAddresses && $order->orderAddresses->isNotEmpty())
                        @php $addr = $order->orderAddresses->first(); @endphp
                        <strong>{{ $addr->name ?? $order->orderUser->name }}</strong><br>
                        {{ $addr->street_address ?? '' }}<br>
                        {{ $addr->city ?? '' }}, {{ $addr->state ?? '' }} {{ $addr->zip ?? '' }}<br>
                        @if($addr->phone)
                            {{ $addr->phone }}<br>
                        @endif
                    @else
                        <strong>{{ $order->orderUser->name }}</strong><br>
                        {{ $order->orderUser->email }}
                    @endif
                </p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->product->name ?? $item->variant->name ?? 'Product' }}</strong>
                            @if($item->variant)
                                <br><small style="color: #6b7280;">{{ $item->variant->name ?? '' }}</small>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $item->quantity }}</td>
                        <td style="text-align: right;">{{ number_format($item->price, 2) }}</td>
                        <td style="text-align: right;">{{ number_format($item->quantity * $item->price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary -->
        <div class="summary">
            <table class="summary-table">
                <tr>
                    <td>Subtotal:</td>
                    <td>{{ number_format($order->sub_total, 2) }}</td>
                </tr>
                @if($order->discount_amount)
                    <tr>
                        <td>Discount:</td>
                        <td>-{{ number_format($order->discount_amount, 2) }}</td>
                    </tr>
                @endif
                @if($order->tax_amount)
                    <tr>
                        <td>Tax:</td>
                        <td>{{ number_format($order->tax_amount, 2) }}</td>
                    </tr>
                @endif
                @if($order->shipping_amount)
                    <tr>
                        <td>Shipping:</td>
                        <td>{{ number_format($order->shipping_amount, 2) }}</td>
                    </tr>
                @endif
                <tr class="total">
                    <td>Total:</td>
                    <td>{{ number_format($order->grand_total, 2) }}</td>
                </tr>
            </table>
        </div>

        <!-- Notes -->
        @if($order->notes)
            <div class="notes">
                <h4>Order Notes</h4>
                <p>{{ $order->notes }}</p>
            </div>
        @endif

        <!-- Footer -->
        <footer>
            <p>Thank you for your business. This is a system-generated invoice.</p>
            <p>For questions or concerns, please contact us at {{ config('mail.from.address') }}</p>
        </footer>
    </div>
</body>

</html>
