<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Tax Invoice</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #1f2937;
            background: #f3f4f6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .container {
            max-width: 720px;
            margin: 20px auto;
            background: #ffffff;
            padding: 32px;
        }

        .heading {
            font-size: 24px;
            font-weight: bold;
            color: #111827;
        }

        .sub {
            font-size: 12px;
            color: #6b7280;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .mt-10 {
            margin-top: 10px;
        }

        .mt-20 {
            margin-top: 20px;
        }

        .mt-30 {
            margin-top: 30px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            background: #e5e7eb;
            font-size: 11px;
            border-radius: 4px;
        }

        .items th {
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
            padding: 10px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .items td {
            border-bottom: 1px solid #e5e7eb;
            padding: 10px;
        }

        .total-box {
            background: #f9fafb;
            padding: 16px;
            border-radius: 6px;
        }

        .total-row td {
            padding: 6px 0;
        }

        .grand-total {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- Header -->
        <table>
            <tr>
                @if (!empty($company))
                    <td>
                        <div class="heading">{{ $company->name }}</div>
                        <div class="sub">{{ $company?->address?->full_address }}</div>
                        <div class="sub">{{ $company?->phone }}</div>
                    </td>
                @endif

                <td class="text-right">
                    <div class="badge">Tax Invoice</div>
                    <div class="mt-10 sub">
                        Invoice #: <strong>{{ $order->invoice_number }}</strong><br>
                        Date: {{ $order->created_at }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Bill To -->
        <table class="mt-30">
            <tr>
                <td>
                    <strong>Invoice To</strong><br>
                    {{ $creator->name ?? 'N/A' }}<br>
                    <span class="sub">
                        {{ $creator->address_line_1 ?? '' }}<br>
                        {{ $creator->address_line_2 ?? '' }}
                    </span>
                </td>
            </tr>
        </table>

        <!-- Items -->
        <table class="items mt-30">
            <thead>
                <tr>
                    <th align="left">Product / Service</th>
                    <th width="70" class="text-center">Qty</th>
                    <th width="100" class="text-center">Unit</th>
                    <th width="120" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderItems as $item)
                    <tr>
                        <td>{{ $item->variant->product->name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-center">{{ currency_format($item->unit_amount) }}</td>
                        <td class="text-right">{{ currency_format($item->total_amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <table class="mt-30">
            <tr>
                <td width="55%"></td>
                <td width="45%">
                    <div class="total-box">
                        <table>
                            <tr class="total-row">
                                <td>Subtotal</td>
                                <td class="text-right">{{ currency_format($order->sub_total) }}</td>
                            </tr>
                            <tr class="total-row">
                                <td>GST ({{ $tax_percentage }}%)</td>
                                <td class="text-right">{{ currency_format($order->tax_amount) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <hr>
                                </td>
                            </tr>
                            <tr class="total-row">
                                <td class="grand-total">Total Due</td>
                                <td class="text-right grand-total">
                                    {{ currency_format($order->grand_total) }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            © {{ date('Y') }} {{ config('app.name') }}. @lang('All rights reserved.')
        </div>

    </div>

</body>

</html>
