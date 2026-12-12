@php
    /** @var \App\Support\Pengaturan $toko */
    $slides = $slides ?? collect();
    $unggulan = $unggulan ?? collect();
    $angka = $angka ?? [];

    $jumlahSlide = $slides->count();
    $produkUtama = $unggulan->first();
    $mediaUtama = $produkUtama?->gambarUtama();

    $statistik = array_values(array_filter([
        ($angka['produk'] ?? 0) > 0 ? [
            'nilai' => number_format((int) $angka['produk'], 0, '.', ','),
            'label' => __('site.home.stats_products'),
        ] : null,
        ($angka['kategori'] ?? 0) > 0 ? [
            'nilai' => number_format((int) $angka['kategori'], 0, '.', ','),
            'label' => __('site.footer.categories'),
        ] : null,
        ($angka['pesanan'] ?? 0) > 0 ? [
            'nilai' => number_format((int) $angka['pesanan'], 0, '.', ','),
            'label' => __('site.home.stats_customers'),
        ] : null,
    ]));

    $judulSlides = $slides
        ->map(fn ($slide): string => $slide->judul() ?: $toko->teks('site_tagline'))
        ->values()
        ->all();
@endphp

{{-- Hero satu layar penuh. Gambar mengisi seluruh section; teks duduk di atas
     scrim gelap agar tetap terbaca di foto apa pun. --}}
<section data-hero
         class="hero-tinggi relative flex items-center overflow-hidden border-b border-slate-900 bg-slate-950 text-white"
         x-data="{
                i: 0,
                n: {{ max(1, $jumlahSlide) }},
                judul: @js($judulSlides),
                jeda: false,
                timer: null,
                bolehGerak: function () {
                    return !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                },
                mulai: function () {
                    clearInterval(this.timer);
                    if (this.n < 2 || this.jeda || !this.bolehGerak()) return;
                    this.timer = setInterval(function () { this.i = (this.i + 1) % this.n; }.bind(this), 7000);
                },
                berhenti: function () { clearInterval(this.timer); this.timer = null; },
                sebelumnya: function () { this.i = (this.i - 1 + this.n) % this.n; this.jeda = true; this.berhenti(); },
                berikutnya: function () { this.i = (this.i + 1) % this.n; this.jeda = true; this.berhenti(); },
                pilih: function (idx) { this.i = idx; this.jeda = true; this.berhenti(); },
                toggle: function () { this.jeda = !this.jeda; if (this.jeda) { this.berhenti(); } else { this.mulai(); } }
             }"
         x-init="mulai()"
         x-on:livewire:navigated.window="i = 0; jeda = false; berhenti(); mulai()">

    {{-- Lapisan gambar penuh. --}}
    <div class="absolute inset-0" aria-hidden="true">
        @forelse ($slides as $idx => $slide)
            <div x-show="i === {{ $idx }}"
                 @if ($idx !== 0) x-cloak @endif
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="absolute inset-0">
                @if ($slide->media_type === 'video' && filled($slide->urlMedia('full')))
                    <video class="h-full w-full object-cover"
                           autoplay muted loop playsinline preload="metadata"
                           x-init="if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { $el.removeAttribute('autoplay'); $el.pause(); }"
                           @if (filled($slide->urlMedia('poster'))) poster="{{ $slide->urlMedia('poster') }}" @endif>
                        <source src="{{ $slide->urlMedia('full') }}" type="video/mp4">
                    </video>
                @elseif (filled($slide->urlMedia('full')))
                    <picture class="block h-full w-full">
                        @if (filled($slide->urlMedia('mobile')))
                            <source media="(max-width: 639px)" srcset="{{ $slide->urlMedia('mobile') }}">
                        @endif
                        <img src="{{ $slide->urlMedia('full') }}"
                             alt=""
                             width="1600" height="1200"
                             style="object-position: {{ $slide->posisiFokus() }}"
                             class="h-full w-full object-cover"
                             @if ($idx === 0) fetchpriority="high" @else loading="lazy" @endif
                             decoding="async">
                    </picture>
                @endif
            </div>
        @empty
            @if ($mediaUtama && $produkUtama)
                <img src="{{ $mediaUtama->url('full') }}"
                     alt=""
                     width="{{ $mediaUtama->width ?: 1600 }}"
                     height="{{ $mediaUtama->height ?: 1200 }}"
                     class="h-full w-full object-cover"
                     fetchpriority="high"
                     decoding="async">
            @else
                <div class="flex h-full w-full items-center justify-center bg-slate-950">
                    <span class="merek-pita h-20 w-9" aria-hidden="true"></span>
                </div>
            @endif
        @endforelse

        {{-- Scrim: gelap di kiri tempat teks, lebih ringan di kanan. --}}
        <div class="absolute inset-0 bg-gradient-to-r from-black/90 via-black/65 to-black/25"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-black/25"></div>
    </div>

    <div class="livery-garis absolute inset-x-0 top-0 z-30" aria-hidden="true"></div>

    {{-- Label dan kendali slider. --}}
    <div class="absolute inset-x-0 top-0 z-30 flex items-start justify-between gap-3 p-4 sm:p-6">
        <div class="flex items-center gap-2 rounded-lg bg-black/35 px-2.5 py-1.5 text-white backdrop-blur-sm">
            <span class="text-[10px] font-bold uppercase tracking-[0.14em]">
                {{ __('site.home.products_eyebrow') }}
            </span>

            @if ($jumlahSlide > 1)
                <span class="tech text-[10px] text-white/70">
                    <span x-text="String(i + 1).padStart(2, '0')">01</span> / {{ str_pad((string) $jumlahSlide, 2, '0', STR_PAD_LEFT) }}
                </span>
            @endif
        </div>

        @if ($jumlahSlide > 1)
            <div class="flex items-center gap-1">
                <button type="button" class="hero-kendali border-white/50 bg-white text-slate-900 shadow-sm" @click="sebelumnya()"
                        aria-label="{{ __('site.home.hero_prev') }}">
                    <x-ikon name="chevron-left" :size="18" />
                </button>
                <button type="button" class="hero-kendali border-white/50 bg-white text-slate-900 shadow-sm" @click="berikutnya()"
                        aria-label="{{ __('site.home.hero_next') }}">
                    <x-ikon name="chevron-right" :size="18" />
                </button>
                <button type="button" class="hero-kendali border-white/50 bg-white text-slate-900 shadow-sm" @click="toggle()"
                        :aria-label="jeda ? '{{ __('site.home.hero_play') }}' : '{{ __('site.home.hero_pause') }}'"
                        :title="jeda ? '{{ __('site.home.hero_play') }}' : '{{ __('site.home.hero_pause') }}'">
                    <svg x-show="!jeda" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <rect x="6" y="4" width="4" height="16" rx="1"></rect>
                        <rect x="14" y="4" width="4" height="16" rx="1"></rect>
                    </svg>
                    <svg x-show="jeda" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M7 4l13 8-13 8z"></path>
                    </svg>
                </button>
            </div>
        @endif
    </div>

    {{-- Teks. --}}
    <div class="container-page relative z-20 w-full py-16 sm:py-20 lg:py-24">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2.5">
                <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/80">
                    {{ __('site.home.hero_eyebrow') }}
                </p>
            </div>

            @if ($slides->isEmpty())
                <h1 class="mt-4 text-4xl tracking-tight text-white sm:text-5xl lg:text-6xl">
                    {{ __('site.home.hero_headline') }}
                </h1>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-200 sm:mt-5 sm:text-lg">
                    {{ $toko->teks('site_description', __('site.home.hero_subheadline')) }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3 sm:mt-7">
                    <a href="{{ route('front.products.index') }}" class="btn btn-primary">
                        {{ __('site.home.hero_cta_catalog') }}
                    </a>
                </div>
            @else
                <h1 class="mt-4 text-4xl tracking-tight text-white sm:text-5xl lg:text-6xl"
                    aria-live="polite"
                    x-text="judul[i]">{{ $judulSlides[0] ?? __('site.home.hero_headline') }}</h1>

                <div class="relative mt-5 min-h-[8.5rem] sm:min-h-[10rem]">
                    @foreach ($slides as $idx => $slide)
                        @php
                            $subSlide = $slide->subjudul() ?: $toko->teks('site_description');
                            $hrefUtama = $slide->hrefTombolUtama();
                            $hrefKedua = $slide->hrefTombolKedua();
                        @endphp

                        <div x-show="i === {{ $idx }}"
                             @if ($idx !== 0) x-cloak @endif
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="{{ $idx === 0 ? '' : 'absolute inset-0' }}">
                            <p class="max-w-xl text-base leading-relaxed text-slate-200 sm:text-lg">
                                {{ $subSlide }}
                            </p>

                            <div class="mt-6 flex flex-wrap items-center gap-3 sm:mt-7">
                                @if ($hrefUtama !== null && filled($slide->labelTombolUtama()))
                                    <a href="{{ $hrefUtama }}" class="btn btn-primary">
                                        {{ $slide->labelTombolUtama() }}
                                    </a>
                                @else
                                    <a href="{{ route('front.products.index') }}" class="btn btn-primary">
                                        {{ __('site.home.hero_cta_catalog') }}
                                    </a>
                                @endif

                                @if ($hrefKedua !== null && filled($slide->labelTombolKedua()))
                                    <a href="{{ $hrefKedua }}" class="btn btn-outline border-white/50 bg-white/10 text-white hover:bg-white/20 hover:text-white">
                                        {{ $slide->labelTombolKedua() }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($statistik !== [])
                <dl class="mt-6 grid max-w-lg grid-cols-3 gap-3 border-t border-white/25 pt-4 sm:mt-9 sm:gap-4 sm:pt-5">
                    @foreach ($statistik as $stat)
                        <div>
                            <dd class="stat-angka text-2xl text-white sm:text-3xl">{{ $stat['nilai'] }}</dd>
                            <dt class="mt-1 text-xs font-medium text-white/70">{{ $stat['label'] }}</dt>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>
</section>
