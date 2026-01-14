@component('mail::message')
## Hello {{ $user->first_name }}

Your password has been successfully set.

You can now log in to your account and start using our services.

@if($type == 'token')
@component('mail::button', ['url' => $web_url])
Login Now
@endcomponent
@else
@component('mail::button', ['url' => $mobile_url])
Visit App
@endcomponent
@endif

If you did not perform this action, please contact our support team immediately.

Thanks,  
{{ config('app.name') }}
@endcomponent
