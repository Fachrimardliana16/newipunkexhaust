@component('mail::message')
# SMTP configuration works

This is a test email from the {{ $toko->teks('site_name', 'Ipunk Exhaust') }} admin panel.

@component('mail::panel')
**Delivered to:** {{ $tujuan }}

**Sent at:** {{ $waktu->format('j M Y, H:i') }}

If you received this message, your SMTP settings are correct and order notifications will be delivered to this address.
@endcomponent

@component('mail::button', ['url' => route('admin.dashboard')])
Open admin panel
@endcomponent

Regards,
{{ $toko->teks('site_name', 'Ipunk Exhaust') }}
@endcomponent
