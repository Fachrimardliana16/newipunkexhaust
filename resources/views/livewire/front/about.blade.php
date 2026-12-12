<div>
    @php
        /** @var \App\Support\Pengaturan $toko */
        $judulHalaman = $toko->teks('about_judul') ?: __('site.home.about_judul');
        $proses = $toko->teks('about_proses');
        $deskripsi = $toko->teks('site_description');
        $alamat = $toko->teks('address_full');
        $jam = $toko->teks('operational_hours');

        $langkah = collect(range(1, 3))
            ->map(fn (int $i): array => [
                'judul' => (string) $toko->teks('about_langkah_'.$i.'_judul'),
                'isi' => (string) $toko->teks('about_langkah_'.$i.'_isi'),
            ])
            ->filter(fn (array $l): bool => filled($l['judul']) || filled($l['isi']))
            ->values();

        if ($langkah->isEmpty()) {
            $langkah = collect(range(1, 3))->map(fn (int $i): array => [
                'judul' => '',
                'isi' => __('site.home.langkah_'.$i),
            ]);
        }

        $layanan = collect(range(1, 3))
            ->map(fn (int $i): array => [
                'judul' => (string) ($toko->teks('layanan_'.$i.'_judul') ?: __('site.home.layanan_'.$i)),
                'isi' => (string) ($toko->teks('layanan_'.$i.'_isi') ?: __('site.home.layanan_'.$i.'_isi')),
            ])
            ->filter(fn (array $l): bool => filled($l['judul']) || filled($l['isi']))
            ->values();

        $statistik = array_values(array_filter([
            ($angka['produk'] ?? 0) > 0 ? ['nilai' => (int) $angka['produk'], 'label' => __('site.home.stats_products')] : null,
            ($angka['pesanan'] ?? 0) > 0 ? ['nilai' => (int) $angka['pesanan'], 'label' => __('site.home.stats_customers')] : null,
            ($angka['kategori'] ?? 0) > 0 ? ['nilai' => (int) $angka['kategori'], 'label' => __('site.footer.categories')] : null,
        ]));
    @endphp

    {{-- Kepala halaman: narasi di kiri, kartu fakta bengkel di kanan. --}}
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="container-page py-10 sm:py-14 lg:py-20">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-end lg:gap-16">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                        <p class="part-no">01 / {{ __('site.nav.about') }}</p>
                    </div>

                    <h1 class="mt-4 max-w-3xl text-4xl leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                        {{ $judulHalaman }}
                    </h1>

                    @if ($deskripsi !== '')
                        <p class="mt-6 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                            {{ $deskripsi }}
                        </p>
                    @endif

                    @if ($proses !== '')
                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                            {{ $proses }}
                        </p>
                    @endif

                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('front.products.index') }}" class="btn btn-primary">
                            {{ __('site.home.view_all_products') }}
                        </a>
                        <a href="{{ route('front.contact') }}" class="btn btn-outline">
                            {{ __('site.nav.contact') }}
                        </a>
                    </div>
                </div>

                <aside class="border-t-4 border-accent bg-white p-5 shadow-[0_18px_50px_-42px_rgb(15_23_42/0.7)] sm:p-6">
                    <p class="part-no">{{ __('site.home.stats_judul') }}</p>

                    @if ($statistik !== [])
                        <dl class="mt-5 divide-y divide-slate-200">
                            @foreach ($statistik as $stat)
                                <div class="flex items-baseline justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ $stat['label'] }}</dt>
                                    <dd class="stat-angka text-3xl">{{ number_format($stat['nilai'], 0, '.', ',') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <div class="measure-line my-5"></div>

                    @if ($alamat !== '')
                        <p class="text-sm leading-relaxed text-slate-600">{{ $alamat }}</p>
                    @endif

                    @if ($jam !== '')
                        <p class="mt-2 flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <x-ikon name="clock" :size="14" class="flex-none" />
                            {{ $jam }}
                        </p>
                    @endif
                </aside>
            </div>
        </div>
    </section>

    {{-- Proses: rel vertikal, bukan tiga kartu sejajar. --}}
    <section class="bg-white" aria-labelledby="judul-proses">
        <div class="container-page py-12 lg:py-20">
            <div class="grid gap-10 lg:grid-cols-[19rem_minmax(0,1fr)] lg:gap-16">
                <div class="lg:sticky lg:top-28 lg:self-start">
                    <p class="part-no">02 / {{ __('site.home.langkah_part') }}</p>
                    <h2 id="judul-proses" class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl">
                        {{ __('site.home.langkah_judul') }}
                    </h2>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-600">
                        {{ __('site.home.cta_body') }}
                    </p>
                </div>

                <ol class="relative border-l border-slate-200 pl-6 sm:pl-8">
                    @foreach ($langkah as $i => $l)
                        <li class="relative pb-10 last:pb-0">
                            <span class="absolute -left-[2.1rem] top-0 flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-bold text-accent sm:-left-[2.6rem]"
                                  aria-hidden="true">
                                {{ $i + 1 }}
                            </span>
                            <span class="tech text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                {{ __('site.home.langkah_judul_singkat') }} {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            @if ($l['judul'] !== '')
                                <h3 class="mt-1 text-xl font-extrabold tracking-tight text-slate-900">{{ $l['judul'] }}</h3>
                            @endif
                            @if ($l['isi'] !== '')
                                <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600">{{ $l['isi'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- Layanan: satu panel utama gelap + dua baris pendukung. --}}
    @if ($layanan->isNotEmpty())
        <section class="border-y border-slate-200 bg-slate-50" aria-labelledby="judul-layanan">
            <div class="container-page py-12 lg:py-20">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="part-no">03 / {{ __('site.home.layanan_judul') }}</p>
                        <h2 id="judul-layanan" class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl">
                            {{ __('site.home.layanan_judul') }}
                        </h2>
                    </div>
                </div>

                <div class="mt-8 grid gap-5 lg:grid-cols-2">
                    @foreach ($layanan as $i => $l)
                        @if ($i === 0)
                            <article class="relative overflow-hidden bg-slate-950 p-6 text-white lg:col-span-2 lg:p-10">
                                <div class="livery-garis absolute inset-x-0 top-0 h-1" aria-hidden="true"></div>
                                <span class="tech text-[11px] font-semibold uppercase tracking-[0.16em] text-white/55">01</span>
                                <h3 class="mt-4 max-w-2xl text-2xl tracking-tight sm:text-3xl">{{ $l['judul'] }}</h3>
                                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">{{ $l['isi'] }}</p>
                            </article>
                        @else
                            <article class="border-t-2 border-slate-900 bg-white p-6 lg:p-8">
                                <span class="tech text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <h3 class="mt-3 text-xl font-extrabold tracking-tight text-slate-900">{{ $l['judul'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $l['isi'] }}</p>
                            </article>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Penutup: satu pita gelap, bukan kartu CTA kecil. --}}
    <section class="bg-white">
        <div class="container-page py-10 lg:py-16">
            <div class="relative overflow-hidden bg-slate-950 p-6 text-white sm:p-10 lg:p-12">
                <div class="livery-garis absolute inset-x-0 top-0 h-1" aria-hidden="true"></div>
                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="part-no text-white/60">{{ __('site.home.cta_part') }}</p>
                        <h2 class="mt-3 max-w-2xl text-2xl tracking-tight sm:text-3xl">{{ __('site.home.cta_title') }}</h2>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-300">{{ __('site.home.cta_body') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('front.contact') }}" class="btn btn-primary">{{ __('site.home.cta_secondary') }}</a>
                        <a href="{{ route('front.products.index') }}" class="btn btn-outline border-white/50 bg-white/10 text-white hover:bg-white/20 hover:text-white">
                            {{ __('site.home.view_all_products') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
