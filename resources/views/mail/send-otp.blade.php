@component('mail::message')
# Your OTP Code

Use the following One-Time Password to complete your login or verification:

## {{ $otp }}

This code is valid for {{ $validFor }} minutes.

Thanks,  
{{ config('app.name') }}
@endcomponent
