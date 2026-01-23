@component('mail::message')
# 📦 Order Successfully Delivered

Hello **{{ $order->orderUser->name ?? 'Valued Customer' }}**,

Your order has been successfully delivered! We're excited to inform you that your purchase has been completed. Please review the invoice details below.

---

## 📋 Delivery Confirmation

- **Order ID:** {{ $order->order_code }}
- **Invoice Number:** {{ $order->invoice_number }}
- **Delivery Date:** {{ $order->updated_at->format('M d, Y h:i A') }}
- **Order Total:** {{ number_format($order->grand_total, 2) }}

---

## 🎁 Order Items

@if($order->orderItems && $order->orderItems->isNotEmpty())
| Item | Quantity | Price | Total |
|------|----------|-------|-------|
@foreach ($order->orderItems as $item)
| {{ $item->product->name ?? $item->variant->name ?? 'Product' }} | {{ $item->quantity }} | {{ number_format($item->price, 2) }} | {{ number_format($item->quantity * $item->price, 2) }} |
@endforeach
@endif

---

## 💰 Payment Summary

| Description | Amount |
|-------------|--------|
| Subtotal | {{ number_format($order->sub_total, 2) }} |
@if($order->discount_amount)
| Discount | -{{ number_format($order->discount_amount, 2) }} |
@endif
@if($order->tax_amount)
| Tax | {{ number_format($order->tax_amount, 2) }} |
@endif
@if($order->shipping_amount)
| Shipping | {{ number_format($order->shipping_amount, 2) }} |
@endif
| **Total** | **{{ number_format($order->grand_total, 2) }}** |

---

## 📍 Delivery Address

@if($order->orderAddresses && $order->orderAddresses->isNotEmpty())
@php
    $address = $order->orderAddresses->first();
@endphp
**{{ $address->name ?? $order->orderUser->name }}**  
{{ $address->street_address ?? '' }}  
{{ $address->city ?? '' }}, {{ $address->state ?? '' }} {{ $address->zip ?? '' }}

@if($address->phone)
📞 **Phone:** {{ $address->phone }}
@endif
@else
**{{ $order->orderUser->name }}**  
@if($order->orderUser->email)
{{ $order->orderUser->email }}
@endif
@if($order->orderUser->phone)
{{ $order->orderUser->phone }}
@endif
@endif

---

## 📝 Thank You!

Thank you for your purchase! We appreciate your business and look forward to serving you again.

@if($order->notes)
**Special Notes:**  
{{ $order->notes }}

---
@endif

If you have any questions about your order or need further assistance, please don't hesitate to contact us.

Best regards,  
**{{ config('app.name') }}**

@if($setting && $setting->email)
📧 [{{ $setting->email->support ?? config('mail.from.address') }}](mailto:{{ $setting->email->support ?? config('mail.from.address') }})
@endif
@endcomponent
