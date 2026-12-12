<div>
    <div class="container-page py-8 lg:py-12">

        <nav class="part-no mb-3 flex flex-wrap items-center gap-x-2" aria-label="Breadcrumb">
            <a href="{{ route('front.home') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('front.products.index') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.products') }}</a>
            @if ($kategoriAktif)
                <span aria-hidden="true">/</span>
                <span>{{ $kategoriAktif->nama() }}</span>
            @endif
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="part-no">01 / {{ __('site.catalog.title') }}</p>
                <h1 class="mt-2 text-3xl tracking-tight text-slate-900 sm:text-4xl">
                    {{ $kategoriAktif?->nama() ?? __('site.catalog.title') }}
                </h1>
                <p class="tech mt-2 text-sm text-slate-600" aria-live="polite">
                    {{ __('site.catalog.result_count', ['count' => $daftar->total()]) }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-outline lg:hidden" wire:click="$toggle('filterTerbuka')"
                        aria-expanded="{{ $filterTerbuka ? 'true' : 'false' }}"
                        aria-controls="panel-filter">
                    <x-ikon name="filter" :size="16" />
                    {{ __('site.catalog.filter') }}
                    @if ($jumlahFilterAktif > 0)
                        <span class="badge badge-accent">{{ $jumlahFilterAktif }}</span>
                    @endif
                </button>

                <label class="visually-hidden" for="urut">{{ __('site.catalog.sort') }}</label>
                <select id="urut" class="field !w-auto" wire:model.live="urut">
                    <option value="newest">{{ __('site.catalog.sort_newest') }}</option>
                    <option value="price_asc">{{ __('site.catalog.sort_price_asc') }}</option>
                    <option value="price_desc">{{ __('site.catalog.sort_price_desc') }}</option>
                    <option value="name">{{ __('site.catalog.sort_name') }}</option>
                </select>
            </div>
        </div>

        {{-- Pencarian dan chip kategori. Chip adalah tombol Livewire, bukan
             tautan, supaya saringan tetap di halaman yang sama. --}}
        <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative w-full lg:max-w-sm">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
                <label class="visually-hidden" for="kata">{{ __('site.common.search') }}</label>
                <input id="kata" type="search" class="field pl-9" wire:model.live.debounce.400ms="kata"
                       placeholder="{{ __('site.home.catalog_search') }}" autocomplete="off">
            </div>

            @error('kata')
                <p class="text-xs text-danger">{{ $message }}</p>
            @enderror

            <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none"
                 role="group" aria-label="{{ __('site.nav.categories') }}">
                <button type="button" wire:click="$set('kategoriSlug', '')"
                        aria-pressed="{{ $kategoriSlug === '' ? 'true' : 'false' }}"
                        class="inline-flex min-h-[44px] shrink-0 items-center rounded-full px-4 text-xs font-bold uppercase tracking-wider transition
                               {{ $kategoriSlug === '' ? 'bg-accent text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-accent hover:text-accent-hover' }}">
                    {{ __('site.common.all') }}
                </button>

                @foreach ($semuaKategori as $kat)
                    <button type="button" wire:click="$set('kategoriSlug', '{{ $kat->slug }}')"
                            aria-pressed="{{ $kategoriSlug === $kat->slug ? 'true' : 'false' }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center rounded-full px-4 text-xs font-bold uppercase tracking-wider transition
                                   {{ $kategoriSlug === $kat->slug ? 'bg-accent text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-accent hover:text-accent-hover' }}">
                        {{ $kat->nama() }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($jumlahFilterAktif > 0)
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="part-no">{{ __('site.catalog.active_filters') }}</span>

                @if (filled($kata))
                    <button type="button" wire:click="$set('kata', '')" class="inline-flex min-h-[44px] items-center">
                        <span class="badge badge-neutral gap-1">
                            "{{ $kata }}"
                            <x-ikon name="close" :size="12" />
                        </span>
                        <span class="visually-hidden">{{ __('site.catalog.remove_filter') }}</span>
                    </button>
                @endif

                @if ($kategoriAktif)
                    <button type="button" wire:click="$set('kategoriSlug', '')" class="inline-flex min-h-[44px] items-center">
                        <span class="badge badge-neutral gap-1">
                            {{ $kategoriAktif->nama() }}
                            <x-ikon name="close" :size="12" />
                        </span>
                        <span class="visually-hidden">{{ __('site.catalog.remove_filter') }}</span>
                    </button>
                @endif

                @if (filled($hargaMin) || filled($hargaMaks))
                    <button type="button" wire:click="$set('hargaMin', ''); $set('hargaMaks', '')" class="inline-flex min-h-[44px] items-center">
                        <span class="badge badge-neutral gap-1">
                            {{ __('site.catalog.price_range') }}: {{ filled($hargaMin) ? dolar($hargaMin) : '$0' }} - {{ filled($hargaMaks) ? dolar($hargaMaks) : '∞' }}
                            <x-ikon name="close" :size="12" />
                        </span>
                        <span class="visually-hidden">{{ __('site.catalog.remove_filter') }}</span>
                    </button>
                @endif

                <button type="button" class="inline-flex min-h-[44px] items-center text-xs text-slate-500 underline underline-offset-4 hover:text-accent-hover" wire:click="bersihkan">
                    {{ __('site.catalog.reset') }}
                </button>
            </div>
        @endif

        {{-- Panel harga. Selalu terbuka di desktop; di ponsel dibuka tombol
             Filter dan jumlah saringan yang menyala tampil di tombol itu. --}}
        <div id="panel-filter" class="{{ $filterTerbuka ? 'block' : 'hidden' }} mt-4 lg:block">
            <div class="plate flex flex-col gap-4 p-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div>
                        <label class="label" for="harga-min">{{ __('site.catalog.price_range') }} (USD)</label>
                        <div class="flex items-center gap-2">
                            <label class="visually-hidden" for="harga-min">{{ __('site.catalog.min') }}</label>
                            <input id="harga-min" type="number" inputmode="decimal" min="0" step="1"
                                   class="field !min-h-[44px] !w-28" placeholder="{{ __('site.catalog.min') }}"
                                   wire:model.live.debounce.600ms="hargaMin">
                            <span class="text-slate-400" aria-hidden="true">-</span>
                            <label class="visually-hidden" for="harga-maks">{{ __('site.catalog.max') }}</label>
                            <input id="harga-maks" type="number" inputmode="decimal" min="0" step="1"
                                   class="field !min-h-[44px] !w-28" placeholder="{{ __('site.catalog.max') }}"
                                   wire:model.live.debounce.600ms="hargaMaks">
                        </div>
                    </div>
                </div>

                <button type="button" class="btn btn-ghost" wire:click="bersihkan">
                    <x-ikon name="refresh" :size="16" />
                    {{ __('site.catalog.reset') }}
                </button>
            </div>
        </div>

        {{-- Keadaan memuat: kerangka kartu menjaga tinggi halaman. --}}
        <div wire:loading.delay.long wire:target="kata,kategoriSlug,hargaMin,hargaMaks,urut,gotoPage,nextPage,previousPage,bersihkan">
            <p class="visually-hidden" role="status">{{ __('site.catalog.loading') }}</p>
            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6" aria-hidden="true">
                @foreach (range(1, 8) as $i)
                    <div class="plate overflow-hidden">
                        <div class="skeleton aspect-square rounded-none"></div>
                        <div class="space-y-2 p-3 lg:p-4">
                            <div class="skeleton h-3 w-1/3"></div>
                            <div class="skeleton h-4 w-4/5"></div>
                            <div class="skeleton h-3 w-1/4"></div>
                            <div class="skeleton h-10 w-full"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div wire:loading.remove wire:target="kata,kategoriSlug,hargaMin,hargaMaks,urut,gotoPage,nextPage,previousPage,bersihkan">
            @if ($daftar->isEmpty())
                <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center sm:p-12">
                    <x-ikon name="search" :size="32" class="mx-auto text-slate-400" />
                    <p class="mt-4 text-lg font-bold text-slate-900">{{ __('site.product.empty') }}</p>
                    <p class="mx-auto mt-1 max-w-xl text-sm text-slate-600">
                        @if ($jumlahFilterAktif > 1)
                            {{ __('site.catalog.empty_multi', ['count' => $jumlahFilterAktif]) }}
                        @elseif (filled($kata))
                            {{ __('site.catalog.empty_keyword', ['kata' => $kata]) }}
                        @elseif ($kategoriAktif)
                            {{ __('site.catalog.empty_category', ['kategori' => $kategoriAktif->nama()]) }}
                        @else
                            {{ __('site.product.empty_hint') }}
                        @endif
                    </p>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                        <button type="button" class="btn btn-primary" wire:click="bersihkan">
                            <x-ikon name="refresh" :size="16" />
                            {{ __('site.catalog.reset') }}
                        </button>
                        @if ($kategoriAktif)
                            <button type="button" class="btn btn-outline" wire:click="$set('kategoriSlug', '')">
                                {{ __('site.catalog.see_all') }}
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
                    @foreach ($daftar as $produk)
                        <x-kartu-produk :produk="$produk" :suka="$suka" />
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $daftar->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
