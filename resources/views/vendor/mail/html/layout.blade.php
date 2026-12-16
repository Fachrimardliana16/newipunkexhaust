<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ config('app.name') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.inner-body { width: 100% !important; }
.footer { width: 100% !important; }
}
@media only screen and (max-width: 500px) {
.button { width: 100% !important; }
}
</style>
{!! $head ?? '' !!}
</head>
<body>

@php
    $tokoEmail = \App\Support\Pengaturan::instance();
    $namaTokoEmail = $tokoEmail->teks('site_name', 'Ipunk Exhaust');
    $urlLogoEmail = route('front.email-logo');
@endphp

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="border: hidden !important;">
<table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<!-- Body content -->
<tr>
<td class="content-cell">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 0 0 24px; border-bottom: 1px solid #e5e9ef;">
<tr>
<td style="padding: 0 0 20px;">
<a href="{{ url('/') }}" style="text-decoration: none; display: inline-block;">
<img src="{{ $urlLogoEmail }}" alt="{{ $namaTokoEmail }}" height="42" style="display: block; height: 42px; width: auto; max-width: 200px; border: 0; outline: none; text-decoration: none;">
</a>
</td>
</tr>
</table>

{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>
