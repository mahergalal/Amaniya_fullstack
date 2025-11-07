@component('mail::message')
# Reset your Amaniya password

Hi {{ $user->name }},

We received a request to reset the password for your Amaniya account. Use the verification code below to continue.

@component('mail::panel')
**{{ $otp }}**
@endcomponent

This code will expire in {{ $expiresInMinutes }} minutes. If you did not request this change, you can safely ignore this email.

Thanks,<br>
The Amaniya Team
@endcomponent


