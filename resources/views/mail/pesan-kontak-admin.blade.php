{{--
    Email to the store owner when the public contact form is submitted.

    The visitor's address is set as Reply-To by the Mailable, so replying from
    the mail client writes directly to the visitor without copying an address.
--}}
@component('mail::message')
# New contact message

**From:** {{ $pesan->name }}
**Email:** {{ $pesan->email }}
@if (filled($pesan->phone))
**Phone:** {{ $pesan->phone }}
@endif
**Subject:** {{ filled($pesan->subject) ? $pesan->subject : 'Contact form' }}

@component('mail::panel')
{{ $pesan->message }}
@endcomponent

@component('mail::button', ['url' => $urlPanel])
Open in admin panel
@endcomponent

Sent {{ $pesan->created_at?->format('j M Y, H:i') }} from the {{ $toko->teks('site_name', 'Ipunk Exhaust') }} contact page.
@endcomponent
