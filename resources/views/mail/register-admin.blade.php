@component('mail::message')

Hello, {{ $addedBy?->fullname ?? 'Admin' }}

New account has registered now. Please review with following details

@component('mail::panel')
@if(!empty($user->fullname))
**Name:** {{ $user->fullname }}  
@endif
**Email:** {{ $user->email }}  
@if(!empty($user->role))
**Role:** {{ $user->role }}  
@endif
**Registered At:** {{ $user->created_at }}
@endcomponent

Thanks,
{{ config('app.name') }}
@endcomponent