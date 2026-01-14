@component('mail::message')
# 🧾 New Order Received

Hello Admin,

A new order has been placed successfully. Below are the details.

---

## 👤 Customer Information
- **Name:** {{ $name }}
- **Email:** {{ $creator->email }}

@if(!empty($creator->phone))
- **Phone:** {{ $creator->phone }}
@endif

@if(!empty($creator->address))
- **Address:** {{ $creator->address->address }}
@endif

---

## 📦 Order Summary
- **Order ID:** {{ $order->order_code }}

@component('mail::table')
| Item Name | Unit Price | Quantity | Price |
|-----------|------------|----------|-------|
@foreach ($order->orderItems as $item)
| {{ $item->variant->product->name }} | {{ number_format($item->unit_amount, 2) }} | {{ $item->quantity }} | {{ number_format($item->total_price, 2) }} |
@endforeach
| **Total** |            |          | **{{ number_format($order->grand_total, 2) }}** |
@endcomponent

@component('mail::button', ['url' => route('admin.orders.show', $order->uuid)])
View Order in Admin Panel
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
