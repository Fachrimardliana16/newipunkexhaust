<x-mail::layout>
@php
    $toko = $toko ?? \App\Support\Pengaturan::instance();
@endphp
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="url('/')">
{{ $toko->teks('site_name', 'Ipunk Exhaust') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{{ $toko->teks('site_name', 'Ipunk Exhaust') }} · © {{ date('Y') }} {{ __('All rights reserved.') }}
@php
    $alamatFooter = $toko->teks('address_full', '');
    $emailFooter = $toko->teks('contact_email', '');
@endphp
@if ($alamatFooter !== '')
<br>{{ $alamatFooter }}
@endif
@if ($emailFooter !== '')
<br><a href="mailto:{{ $emailFooter }}">{{ $emailFooter }}</a>
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
