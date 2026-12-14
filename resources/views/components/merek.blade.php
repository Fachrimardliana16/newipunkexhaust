@props(['ukuran' => 'navbar', 'terang' => false])

{{--
    Merek toko.

    Urutan sumber:
      1. Logo unggahan panel (`site_logo_light`, lalu `site_logo_dark`).
      2. Wordmark teks dari `site_name` + pita livery.

    Wordmark teks adalah placeholder jujur, bukan logo karangan. Ia memakai
    nama toko yang benar-benar tersimpan di pengaturan, jadi begitu pemilik
    mengunggah logo, komponen ini otomatis memakai gambar itu.

    Nama dipecah pada spasi pertama: kata pertama biru, sisanya merah,
    mengikuti pembagian warna pada pita livery. Nama satu kata dicetak utuh
    dengan warna ink agar tidak terbagi di tengah kata.
--}}
@php
    /** @var \App\Support\Pengaturan $toko */
    $toko = $toko ?? \App\Support\Pengaturan::instance();

    $nama = trim((string) $toko->teks('site_name', __('site.brand.fallback_name')));

    $logo = \App\Models\ProductMedia::urlMedia(
        $terang
            ? ($toko->teks('site_logo_dark') ?: $toko->teks('site_logo_light'))
            : ($toko->teks('site_logo_light') ?: $toko->teks('site_logo_dark'))
    );

    $bagian = preg_split('/\s+/', $nama, 2) ?: [$nama];
    $awal = $bagian[0] ?? $nama;
    $sisa = trim($bagian[1] ?? '');

    $kelasTeks = $ukuran === 'footer'
        ? 'text-[1.35rem] sm:text-2xl'
        : 'text-[0.95rem] sm:text-xl';

    $kelasPita = $ukuran === 'footer'
        ? ''
        : '!h-[24px] !w-[11px] sm:!h-[30px] sm:!w-3.5';

    $kelasAwal = $terang ? 'text-sky-300' : 'text-tech';
    $kelasSisa = $terang ? 'text-red-300' : 'text-accent';
@endphp

@if (filled($logo))
    <img src="{{ $logo }}"
         alt="{{ $nama }}"
         width="948" height="263"
         loading="{{ $ukuran === 'footer' ? 'lazy' : 'eager' }}"
         decoding="async"
         class="h-7 w-auto max-w-[54vw] object-contain sm:h-8">
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 sm:gap-2.5']) }}>
        <span class="merek-pita {{ $kelasPita }}" aria-hidden="true"></span>
        <span class="merek-kata {{ $kelasTeks }}">
            <span class="{{ $sisa !== '' ? $kelasAwal : ($terang ? 'text-white' : 'text-ink') }}">{{ $awal }}</span>
            @if ($sisa !== '')
                <span class="{{ $kelasSisa }}">{{ $sisa }}</span>
            @endif
        </span>
    </span>
@endif
