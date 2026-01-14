@component('mail::message')
# Order Update

Order ID: **{{ $orderId }}**  
Status: **{{ $status }}**

@component('mail::button', ['url' => $trackingUrl])
Track Your Order
@endcomponent

We’ll notify you of any changes.  
{{ config('app.name') }}
@endcomponent
