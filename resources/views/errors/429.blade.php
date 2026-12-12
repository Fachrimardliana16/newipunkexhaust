@php
    $detik = (int) ($retryAfter ?? (($menit ?? 1) * 60));
@endphp
@include('errors.layout', [
    'kode' => 429,
    'headline' => __('site.errors.429_title'),
    'pesan' => __('site.errors.429_body', ['seconds' => $detik]),
])
