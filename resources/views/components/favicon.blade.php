{{--
    Ikon tab peramban.

    Satu sumber untuk halaman depan, panel admin, dan halaman masuk. Sebelumnya
    panel admin tidak memasang <link rel="icon"> sama sekali, sehingga peramban
    memakai /favicon.ico bawaan dan favicon yang diunggah lewat pengaturan tidak
    pernah terlihat di sana.

    Saat favicon unggahan ada, hanya tautan itu yang dirender. Menaruhnya di
    samping /favicon.ico membuat peramban bebas memilih ikon bawaan, dan itulah
    yang membuat ikon lama tetap tampil setelah favicon diganti.
--}}
@php
    /** @var \App\Support\Pengaturan $toko */
    $toko = $toko ?? \App\Support\Pengaturan::instance();

    $jalur = (string) $toko->teks('site_favicon', '');
    $url = \App\Models\ProductMedia::urlMedia($jalur);

    $ekstensi = strtolower(pathinfo(parse_url($jalur, PHP_URL_PATH) ?: $jalur, PATHINFO_EXTENSION));

    $tipe = match ($ekstensi) {
        'png' => 'image/png',
        'webp' => 'image/webp',
        'jpg', 'jpeg' => 'image/jpeg',
        'avif' => 'image/avif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        default => null,
    };

    // Jalur unggahan sudah memuat stempel waktu, tetapi beberapa peramban
    // menyimpan favicon lebih agresif daripada aset lain. Versi berkas membuat
    // URL berubah ketika berkas benar-benar berubah, tanpa mengirim ulang
    // gambar yang sama pada setiap permintaan.
    $versi = null;
    $lokal = storage_path('app/public/'.ltrim($jalur, '/'));

    if ($jalur !== '' && is_file($lokal)) {
        $versi = (string) filemtime($lokal);
    }

    $href = filled($url) ? $url.($versi !== null ? '?v='.$versi : '') : null;
@endphp

@if ($href !== null)
    <link rel="icon" data-favicon href="{{ $href }}" @if ($tipe !== null) type="{{ $tipe }}" @endif>
@else
    <link rel="icon" data-favicon href="/favicon.ico" sizes="any">
    <link rel="icon" data-favicon type="image/png" href="/ikon-pwa-192.png">
@endif
