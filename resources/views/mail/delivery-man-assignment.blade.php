@component('mail::message')
# 🚚 New Order Assignment

Hello **{{ $deliveryMan->name ?? 'Delivery Partner' }}**,

You have been assigned a new order for delivery. Please review the details below and ensure timely delivery.

---

## 📦 Order Details

- **Order ID:** {{ $order->order_code }}
{{-- - **Order Date:** {{ $order->created_at->format('M d, Y h:i A') }} --}}
- **Order Date:** {{ $order->created_at }}
- **Status:** {{ ucfirst($order->status) }}
- **Delivery Method:** {{ ucfirst($order->delivery_method ?? 'Standard') }}

---

## 📍 Delivery Address

@if($order->shippingAddress)
**{{ $order->shippingAddress->name ?? $order->orderUser->name }}**  
{{ $order->shippingAddress->full_address }}

@if($order->shippingAddress->phone)
📞 **Phone:** {{ $order->shippingAddress->phone }}
@endif
@else
**Customer:** {{ $order->orderUser->name }}  
@if($order->orderUser->email)
📧 **Email:** {{ $order->orderUser->email }}
@endif
@if($order->orderUser->phone)
📞 **Phone:** {{ $order->orderUser->phone }}
@endif
@endif

---

## 🛍️ Order Items

@if($order->orderItems && $order->orderItems->isNotEmpty())
| Item | Quantity | Price |
|------|----------|-------|
@foreach ($order->orderItems as $item)
| {{ $item->product->name ?? $item->variant->name ?? 'Product' }} | {{ $item->quantity }} | {{ number_format($item->price, 2) }} |
@endforeach
| **Total** | | **{{ number_format($order->grand_total, 2) }}** |
@endif

---

@if($order->notes)
## 📝 Special Instructions

{{ $order->notes }}

---
@endif

@component('mail::button', ['url' => $url ?? '#'])
View Order Details
@endcomponent

Please contact the customer if you need any clarification regarding the delivery.

Thank you for your service!

---

Best regards,  
**{{ config('app.name') }}**

@if($setting && $setting->email)
📧 {{ $setting->email->support ?? config('mail.from.address') }}
@endif
@endcomponent
