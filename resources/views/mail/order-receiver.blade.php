@component('mail::message')
# Order Confirmation

Dear {{ $creator->first_name }},

Thank you for your order! Your order #{{ $order->order_code }} has been successfully placed. Below are the details of your purchase:

@component('mail::table')
| Item Name | Unit Price | Quantity | Price |
|-----------|------------|----------|-------|
@foreach ($order->orderItems as $item)
| {{ $item->variant->product->name }} | {{ number_format($item->unit_amount, 2) }} | {{ $item->quantity }} | {{ number_format($item->total_price, 2) }} |
@endforeach
| **Total** |            |          | **{{ number_format($order->grand_total, 2) }}** |
@endcomponent

We will notify you once your order has been shipped. If you have any questions, feel free to contact us at {{ config('app.support_email', 'support@example.com') }}.

@component('mail::button', ['url' => $url])
View Order
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent