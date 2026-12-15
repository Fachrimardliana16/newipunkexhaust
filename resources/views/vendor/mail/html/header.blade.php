@props(['url'])
@php
    $toko = \App\Support\Pengaturan::instance();
    $jalurLogo = \App\Models\ProductMedia::urlMedia(
        $toko->teks('site_logo_light') ?: $toko->teks('site_logo_dark')
    );
    $urlLogo = $jalurLogo ? url($jalurLogo) : null;
    $namaToko = $toko->teks('site_name', 'Ipunk Exhaust');
@endphp
<tr>
<td class="header" style="padding: 28px 0 14px; text-align: left;">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
@if ($urlLogo)
<img src="{{ $urlLogo }}" alt="{{ $namaToko }}" width="180" style="display: block; width: auto; height: auto; max-height: 52px; max-width: 220px; margin: 0; border: 0;">
@else
<span style="font-size: 22px; font-weight: 800; color: #111827; letter-spacing: -0.02em;">{{ $namaToko }}</span>
@endif
</a>
</td>
</tr>
