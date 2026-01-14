@component('mail::message')

Welcome, {{ $user->name ?: 'User' }}

Your account has been created successfully.

@if(!empty($setPasswordUrl))
<p>
Welcome! Your account has been created successfully.
To get started, please set a password for your account by clicking the button below.
</p>

<p>
This secure link can be used <strong>only once</strong>.
</p>

@component('mail::button', ['url' => $setPasswordUrl])
Set Your Password
@endcomponent

@else
<p>
Welcome back! Your account is already active.
</p>

<p>
You can sign in to your account using the button below.
</p>

@component('mail::button', ['url' => $loginUrl])
Login to Your Account
@endcomponent
@endif

If you did not expect this email, you can safely ignore it.

Thanks,
{{ config('app.name') }}
@endcomponent