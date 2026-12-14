@php
    /** @var \Illuminate\Support\Collection $unggulan */
    $unggulan = $unggulan ?? collect();
    $kategoriTab = $kategori ?? collect();
    $suka = $suka ?? [];
@endphp

@if ($unggulan->isNotEmpty())
    <section id="listing" class="border-b border-slate-200 bg-white py-12 lg:py-24">
        <div class="container-page">

            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="part-no">02 / {{ __('site.home.catalog_eyebrow') }}</p>
                    <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ __('site.home.listing_judul') }}
                    </h2>
                    <p class="mt-3 max-w-xl text-base text-slate-600">
                        {{ __('site.home.listing_sub') }}
                    </p>
                </div>

                <form action="{{ route('front.products.index') }}" method="GET"
                      class="flex w-full max-w-md items-center gap-2 lg:w-auto">
                    <label class="visually-hidden" for="cari-beranda">{{ __('site.nav.search') }}</label>
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input id="cari-beranda" type="search" name="q"
                               class="field pl-9"
                               placeholder="{{ __('site.home.catalog_search') }}"
                               autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary flex-none">
                        {{ __('site.nav.search') }}
                    </button>
                </form>
            </div>

            @if ($kategoriTab->isNotEmpty())
                <div class="mt-6 flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none"
                     role="group" aria-label="{{ __('site.nav.categories') }}">
                    <a href="{{ route('front.products.index') }}"
                       class="inline-flex min-h-[44px] shrink-0 items-center rounded-full bg-accent px-4 text-xs font-bold uppercase tracking-wider text-white">
                        {{ __('site.common.all') }}
                    </a>

                    @foreach ($kategoriTab as $kat)
                        <a href="{{ route('front.category', $kat) }}" wire:navigate
                           class="inline-flex min-h-[44px] shrink-0 items-center rounded-full border border-slate-200 bg-white px-4 text-xs font-bold uppercase tracking-wider text-slate-600 transition hover:border-accent hover:text-accent-hover">
                            {{ $kat->nama() }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                @foreach ($unggulan->take(8) as $produk)
                    <x-kartu-produk :produk="$produk" :suka="$suka" />
                @endforeach
            </div>

            <div class="mt-8 flex justify-center">
                <a href="{{ route('front.products.index') }}" class="btn btn-outline">
                    {{ __('site.home.view_all_products') }}
                </a>
            </div>
        </div>
    </section>
@endif
