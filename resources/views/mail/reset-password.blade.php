@component('mail::message')
    ## Hello {{ $user->first_name }}

    Use the following OTP to reset your password:

    {{ $otp }}

    If you did not request a password reset, please ignore this email.

    Thanks,
    {{ config('app.name') }}
@endcomponent
