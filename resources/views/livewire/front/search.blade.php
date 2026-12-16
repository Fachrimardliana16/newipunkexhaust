<div class="relative min-w-0">
    <label class="visually-hidden" for="cari-produk">{{ __('site.nav.search') }}</label>

    {{-- Kolom pencarian besar: satu fokus, tanpa distraksi. --}}
    <div class="mt-4 flex items-center gap-3 border-b-2 border-slate-900 pb-4 focus-within:border-tech sm:gap-4">
        <x-ikon name="search" :size="26" class="flex-none text-slate-400" />
        <input id="cari-produk" type="search"
               class="w-full border-0 bg-transparent text-2xl font-bold tracking-tight text-slate-900 placeholder:text-slate-400 focus:outline-none sm:text-4xl"
               placeholder="{{ __('site.home.catalog_search') }}"
               autocomplete="off"
               wire:model.live.debounce.300ms="kata">

        <span class="tech hidden flex-none rounded border border-slate-300 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-[0.1em] text-slate-400 sm:inline">
            esc
        </span>
    </div>

    <p class="visually-hidden" role="status" aria-live="polite">
        @if (mb_strlen(trim($kata)) >= 2)
            {{ __('site.search.results_count', ['count' => $produk->count()]) }}
        @endif
    </p>

    @if ($dibatasi)
        <div class="mt-6 border-t-2 border-slate-900 bg-slate-50 p-6">
            <p class="font-semibold text-slate-900">{{ __('site.catalog.rate_limited', ['min' => 1]) }}</p>
        </div>
    @elseif (mb_strlen(trim($kata)) >= 2)
        <div class="mt-6 grid min-w-0 gap-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-12">

            {{-- Kategori yang cocok, sebagai filter cepat. --}}
            <aside>
                <p class="part-no">{{ __('site.nav.categories') }}</p>

                @if ($kategori->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($kategori as $kat)
                            <a href="{{ route('front.products.index', ['kategori' => $kat->slug]) }}"
                               class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-600 transition hover:border-accent hover:text-accent-hover">
                                <x-ikon name="tag" :size="14" />
                                {{ $kat->nama() }}
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ __('site.search.no_categories') }}</p>
                @endif

                <div class="mt-6 border-t border-slate-200 pt-4">
                    <a href="{{ route('front.products.index', ['q' => $kata]) }}" class="text-sm font-semibold text-accent underline-offset-4 hover:underline">
                        {{ __('site.search.all_results') }}
                    </a>
                </div>
            </aside>

            {{-- Hasil utama. --}}
            <div>
                <div class="flex min-w-0 items-baseline justify-between gap-3">
                    <p class="part-no">{{ __('site.nav.products') }}</p>
                    <p class="tech text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                        {{ __('site.search.results_count', ['count' => $produk->count()]) }}
                    </p>
                </div>

                @if ($produk->isNotEmpty())
                    <ul class="mt-3 grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($produk as $p)
                            @php $m = $p->gambarUtama(); @endphp
                            <li class="min-w-0">
                                <a href="{{ route('front.products.show', $p) }}" wire:navigate
                                   class="group flex h-full w-full min-w-0 items-center gap-3 overflow-hidden rounded-lg border border-slate-200 bg-white p-3 transition hover:border-accent">
                                    <span class="block h-16 w-16 flex-none overflow-hidden rounded-md bg-slate-50 p-1">
                                        @if ($m)
                                            <img src="{{ $m->url('thumb') }}"
                                                 width="{{ $m->width ?: 320 }}" height="{{ $m->height ?: 240 }}"
                                                 alt="{{ $m->alt() }}" loading="lazy"
                                                 class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105">
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-slate-900 group-hover:text-accent-hover">{{ $p->judul() }}</span>
                                        <span class="tech mt-0.5 block text-[10px] uppercase tracking-[0.1em] text-slate-400">{{ $p->sku }}</span>
                                        <span class="tech mt-1 block text-sm font-semibold text-accent">{{ harga_produk($p, false) }}</span>
                                    </span>
                                    <x-ikon name="chevron-right" :size="16" class="flex-none text-slate-300 transition group-hover:text-accent" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-3 border-t-2 border-slate-900 bg-slate-50 p-6">
                        <p class="font-semibold text-slate-900">{{ __('site.product.empty') }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ __('site.product.empty_hint') }}</p>
                        <a href="{{ route('front.products.index', ['q' => $kata]) }}" class="btn btn-outline mt-4">
                            {{ __('site.search.all_results') }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="mt-6 grid gap-3 border-t border-slate-200 pt-5 sm:grid-cols-[auto_1fr] sm:items-center">
            <p class="part-no">{{ __('site.nav.search') }}</p>
            <p class="text-sm text-slate-500">{{ __('site.search.min_chars') }}</p>
        </div>
    @endif
</div>
