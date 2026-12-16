@php
    /** @var \App\Support\Pengaturan $toko */
    $unggulan = $unggulan ?? collect();
    $produkUtama = $unggulan->first();
    $mediaUtama = $produkUtama?->gambarUtama();

    $judul = $toko->teks('about_judul') ?: __('site.home.about_judul');
    $urlAbout = filled($toko->teks('about_gambar'))
        ? \App\Models\ProductMedia::urlMedia($toko->teks('about_gambar'))
        : null;
    $proses = $toko->teks('about_proses');
    $deskripsi = $toko->teks('site_description');

    // Tiga jaminan ini berasal dari salinan proyek yang sudah ada dan
    // memang dikerjakan toko: garansi las, uji pasang, dan pengiriman.
    $fitur = [
        ['ikon' => 'shield', 'judul' => __('site.home.fitur_1_judul'), 'sub' => __('site.home.fitur_1_sub')],
        ['ikon' => 'check', 'judul' => __('site.home.fitur_2_judul'), 'sub' => __('site.home.fitur_2_sub')],
        ['ikon' => 'truck', 'judul' => __('site.home.fitur_3_judul'), 'sub' => __('site.home.fitur_3_sub')],
    ];
@endphp

<section id="tentang" class="border-b border-slate-200 bg-slate-50 py-12 lg:py-24">
    <div class="container-page">
        <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-16">

            {{-- Kartu visual: foto produk asli, bukan ilustrasi karangan. --}}
            <div class="lg:col-span-5">
                <div class="plate overflow-hidden p-2.5">
                    @if ($urlAbout)
                        <div class="overflow-hidden rounded-xl bg-slate-100">
                            <img src="{{ $urlAbout }}"
                                 alt="{{ $judul ?: $toko->teks('site_name') }}"
                                 width="1600" height="1200"
                                 loading="lazy" decoding="async"
                                 class="aspect-[4/3] h-full w-full object-cover">
                        </div>
                    @elseif ($mediaUtama && $produkUtama)
                        <a href="{{ route('front.products.show', $produkUtama) }}" wire:navigate
                           class="block overflow-hidden rounded-xl bg-slate-100"
                           aria-label="{{ $produkUtama->judul() }}">
                            <img src="{{ $mediaUtama->url('card') }}"
                                 srcset="{{ $mediaUtama->url('thumb') }} 320w, {{ $mediaUtama->url('card') }} 640w"
                                 sizes="(min-width: 1024px) 40vw, 92vw"
                                 width="{{ $mediaUtama->width ?: 640 }}"
                                 height="{{ $mediaUtama->height ?: 480 }}"
                                 alt="{{ $mediaUtama->alt() ?: $produkUtama->judul() }}"
                                 loading="lazy" decoding="async"
                                 class="aspect-[4/3] h-full w-full object-cover">
                        </a>

                        <div class="flex items-center justify-between gap-3 px-2 pb-1 pt-4">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-tech">
                                    {{ $produkUtama->category?->nama() }}
                                </p>
                                <p class="mt-1 line-clamp-1 text-sm font-bold text-slate-900">
                                    {{ $produkUtama->judul() }}
                                </p>
                            </div>
                            <a href="{{ route('front.products.show', $produkUtama) }}" wire:navigate
                               class="inline-flex min-h-[44px] flex-none items-center text-xs font-semibold text-accent underline-offset-4 hover:underline">
                                {{ __('site.product.view') }}
                            </a>                        </div>
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center rounded-xl border border-slate-200 bg-white">
                            <span class="merek-pita !h-16 !w-7" aria-hidden="true"></span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-7">
                <p class="part-no">01 / {{ __('site.home.about_eyebrow') }}</p>

                <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    {{ $judul }}
                </h2>

                @if ($deskripsi !== '')
                    <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-600">
                        {{ $deskripsi }}
                    </p>
                @endif

                @if ($proses !== '')
                    <p class="mt-3 max-w-2xl text-base leading-relaxed text-slate-600">
                        {{ $proses }}
                    </p>
                @endif

                {{-- Tiga jaminan sebagai baris, bukan tiga kartu identik:
                     bobotnya sama, dan baris menjaga bagian ini tetap tenang. --}}
                <ul class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
                    @foreach ($fitur as $item)
                        <li class="flex items-start gap-4 py-4">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-tech">
                                <x-ikon :name="$item['ikon']" :size="18" />
                            </span>
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $item['judul'] }}</p>
                                <p class="mt-0.5 text-sm leading-relaxed text-slate-600">{{ $item['sub'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <a href="{{ route('front.products.index') }}" class="btn btn-primary">
                        {{ __('site.home.hero_cta_catalog') }}
                    </a>
                    <a href="{{ route('front.about') }}" wire:navigate
                       class="inline-flex min-h-[44px] items-center text-sm font-semibold text-tech underline-offset-4 hover:underline">
                        {{ __('site.nav.about') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
