{{-- Halaman pemeliharaan dengan pesan dari panel.

     Berdiri sendiri, tidak memakai layout front: layout itu memuat navbar,
     keranjang, dan pemanggilan Livewire yang justru ingin dihindari selama
     situs ditutup. Yang dipakai hanya aset build (CSS) supaya tetap bergaya.

     Tanpa JavaScript: halaman ini harus tampil benar walau skrip gagal
     dimuat — dan selama pemeliharaan, itu lebih mungkin terjadi. --}}
@php
    /** @var \App\Support\Pengaturan $toko */
    $toko = \App\Support\Pengaturan::instance();

    $nama = $toko->teks('site_name', __('site.brand.fallback_name'));
    $wa = preg_replace('/\D/', '', (string) $toko->teks('whatsapp_number'));
    $email = trim((string) $toko->teks('contact_email'));
    $jam = trim((string) $toko->teks('operational_hours'));
    $alamat = trim((string) $toko->teks('address_full'));

    $adaKontak = $wa !== '' || $email !== '' || $jam !== '' || $alamat !== '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('site.errors.503_title') }} · {{ $nama }}</title>
    <x-favicon />
    @if (is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="situs-depan min-h-screen bg-bg text-ink antialiased">
    <div class="flex min-h-screen flex-col">
        <div class="livery-garis h-1 w-full" aria-hidden="true"></div>

        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
                <span class="inline-flex min-w-0 items-center">
                    <x-merek />
                </span>

                <span class="tech flex-none text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                    503<span class="hidden sm:inline"> / {{ __('site.maintenance.label') }}</span>
                </span>
            </div>
        </header>

        <main class="flex flex-1 items-center bg-slate-50">
            <div class="mx-auto w-full max-w-6xl px-5 py-12 sm:px-8 lg:py-20">
                <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_23rem] lg:items-start lg:gap-20">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5">
                            <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                            <p class="part-no">{{ __('site.maintenance.label') }}</p>
                        </div>

                        <p class="mt-5 select-none text-[clamp(5rem,13vw,9rem)] font-black leading-[0.8] tracking-[-0.09em] text-slate-200"
                           aria-hidden="true">503</p>

                        <h1 class="mt-5 max-w-3xl text-4xl leading-[1.03] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                            {{ __('site.errors.503_title') }}
                        </h1>

                        <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                            {{ $pesan }}
                        </p>

                        @if ($wa !== '' || $email !== '')
                            <div class="mt-8 flex flex-wrap gap-3">
                                @if ($wa !== '')
                                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer"
                                       class="btn btn-primary">
                                        <x-ikon name="whatsapp" :size="17" />
                                        {{ __('site.maintenance.whatsapp') }}
                                    </a>
                                @endif

                                @if ($email !== '')
                                    <a href="mailto:{{ $email }}" class="btn btn-outline">
                                        <x-ikon name="mail" :size="17" />
                                        {{ __('site.maintenance.email') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <aside class="min-w-0">
                        <div class="border-t-4 border-slate-900 bg-white p-6 shadow-[0_18px_50px_-46px_rgb(15_23_42/0.6)] sm:p-7">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="part-no">01 / {{ __('site.maintenance.status_label') }}</p>
                                <span class="tech text-[10px] font-semibold uppercase tracking-[0.14em] text-accent">
                                    {{ __('site.maintenance.offline') }}
                                </span>
                            </div>

                            <div class="mt-5 flex items-start gap-3">
                                <span class="mt-1.5 h-2.5 w-2.5 flex-none rounded-full bg-accent" aria-hidden="true"></span>
                                <div>
                                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">
                                        {{ __('site.maintenance.status_title') }}
                                    </h2>
                                    <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                        {{ __('site.maintenance.status_body') }}
                                    </p>
                                </div>
                            </div>

                            @if ($adaKontak)
                                <div class="measure-line my-6"></div>

                                <p class="part-no">{{ __('site.maintenance.contact_title') }}</p>

                                <dl class="mt-4 space-y-4 text-sm">
                                    @if ($wa !== '')
                                        <div>
                                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">
                                                {{ __('site.maintenance.whatsapp') }}
                                            </dt>
                                            <dd class="mt-1 flex items-center gap-2">
                                                <x-ikon name="whatsapp" :size="14" class="flex-none text-slate-400" />
                                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer"
                                                   class="tech font-semibold text-slate-700 hover:text-accent-hover">+{{ $wa }}</a>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($email !== '')
                                        <div>
                                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">
                                                {{ __('site.maintenance.email') }}
                                            </dt>
                                            <dd class="mt-1 flex items-center gap-2">
                                                <x-ikon name="mail" :size="14" class="flex-none text-slate-400" />
                                                <a href="mailto:{{ $email }}"
                                                   class="break-all font-semibold text-slate-700 hover:text-accent-hover">{{ $email }}</a>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($jam !== '')
                                        <div>
                                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">
                                                {{ __('site.maintenance.hours') }}
                                            </dt>
                                            <dd class="mt-1 flex items-start gap-2 text-slate-600">
                                                <x-ikon name="clock" :size="14" class="mt-0.5 flex-none text-slate-400" />
                                                <span>{{ $jam }}</span>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($alamat !== '')
                                        <div>
                                            <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">
                                                {{ __('site.maintenance.address') }}
                                            </dt>
                                            <dd class="mt-1 flex items-start gap-2 text-slate-600">
                                                <x-ikon name="map" :size="14" class="mt-0.5 flex-none text-slate-400" />
                                                <span>{{ $alamat }}</span>
                                            </dd>
                                        </div>
                                    @endif
                                </dl>

                                <p class="mt-5 text-xs leading-relaxed text-slate-500">
                                    {{ __('site.maintenance.contact_body') }}
                                </p>
                            @endif
                        </div>
                    </aside>
                </div>
            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <p>{{ $nama }} · {{ now()->year }} · {{ __('site.footer.rights') }}</p>
                <p class="tech font-semibold uppercase tracking-[0.14em] text-slate-400">
                    {{ __('site.maintenance.footer_status') }}
                </p>
            </div>
        </footer>
    </div>
</body>
</html>
