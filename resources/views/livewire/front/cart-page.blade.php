<div>
    <div class="container-page py-8 lg:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                    <p class="part-no">01 / {{ __('site.cart.title') }}</p>
                </div>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ __('site.cart.title') }}</h1>
            </div>

            @if (! $items->isEmpty())
                <p class="tech text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                    {{ $ringkasan['item'] }} {{ __('site.order.item') }}
                </p>
            @endif
        </div>

        {{-- Tiga langkah transaksi; langkah pertama yang sedang dibuka. --}}
        @if (! $items->isEmpty())
            <ol class="mt-7 grid grid-cols-3 gap-2 border-y border-slate-200 py-3 text-[10px] font-bold uppercase tracking-[0.12em]">
                <li class="flex items-center gap-2 text-accent" aria-current="step">
                    <span class="tech flex h-6 w-6 items-center justify-center rounded-full bg-accent text-[11px] text-white">1</span>
                    {{ __('site.cart.title') }}
                </li>
                <li class="flex items-center gap-2 text-slate-400">
                    <span class="tech flex h-6 w-6 items-center justify-center rounded-full border border-slate-300 text-[11px]">2</span>
                    {{ __('site.checkout.title') }}
                </li>
                <li class="flex items-center gap-2 text-slate-400">
                    <span class="tech flex h-6 w-6 items-center justify-center rounded-full border border-slate-300 text-[11px]">3</span>
                    {{ __('site.checkout.payment_method') }}
                </li>
            </ol>
        @endif

        @if ($pesanStok)
            <div class="mt-5 flex items-start gap-2 border-l-2 border-warn bg-white p-3 text-sm text-warn" role="status">
                <x-ikon name="alert" :size="16" class="mt-0.5 flex-none" />
                <span>{{ $pesanStok }}</span>
            </div>
        @endif

        @if ($pesanKupon)
            <div class="mt-5 border-l-2 p-3 text-sm {{ $nadaKupon === 'danger' ? 'border-danger bg-white text-danger' : ($nadaKupon === 'warn' ? 'border-warn bg-white text-warn' : 'border-ok bg-white text-ok') }}">
                {{ $pesanKupon }}
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="mt-10 grid gap-6 border-t-4 border-slate-900 bg-white p-8 shadow-[0_18px_50px_-46px_rgb(15_23_42/0.55)] sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center sm:p-10">
                <p class="tech text-6xl font-bold leading-none text-slate-200" aria-hidden="true">00</p>
                <div>
                    <p class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('site.cart.empty') }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ __('site.cart.empty_hint') }}</p>
                    <a href="{{ route('front.products.index') }}" class="btn btn-primary mt-5">
                        {{ __('site.nav.products') }}
                    </a>
                </div>
            </div>
        @else
            <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_23rem] lg:items-start lg:gap-10">

                <div>
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        {{-- Kepala tabel hanya di layar lebar. --}}
                        <div class="hidden grid-cols-[7rem_minmax(0,1fr)_10rem_9rem] gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500 sm:grid">
                            <span>{{ __('site.order.item') }}</span>
                            <span>{{ __('site.cart.product') }}</span>
                            <span class="text-center">{{ __('site.product.quantity') }}</span>
                            <span class="text-right">{{ __('site.cart.total') }}</span>
                        </div>

                        @foreach ($items as $item)
                            @php
                                $media = $item->product?->gambarUtama();
                                $maks = $item->stokMaksimal();
                            @endphp

                            <div class="grid grid-cols-[5.5rem_minmax(0,1fr)] gap-4 border-b border-slate-200 p-4 last:border-b-0 sm:grid-cols-[7rem_minmax(0,1fr)_10rem_9rem] sm:items-center sm:p-5"
                                 wire:key="item-{{ $item->id }}">
                                <a href="{{ route('front.products.show', $item->product) }}" wire:navigate
                                   class="block h-24 w-24 flex-none overflow-hidden rounded-lg bg-slate-50 p-1 sm:h-20 sm:w-20">
                                    @if ($media)
                                        <img src="{{ $media->url('thumb') }}"
                                             width="{{ $media->width ?: 320 }}" height="{{ $media->height ?: 240 }}"
                                             alt="{{ $media->alt() }}" loading="lazy" decoding="async"
                                             class="h-full w-full object-contain">
                                    @else
                                        <span class="flex h-full items-center justify-center text-dim">
                                            <x-ikon name="image" :size="20" />
                                        </span>
                                    @endif
                                </a>

                                <div class="min-w-0">
                                    <p class="part-no">{{ $item->product?->category?->nama() }}</p>
                                    <a href="{{ route('front.products.show', $item->product) }}" wire:navigate
                                       class="mt-1 line-clamp-2 font-semibold leading-snug text-slate-900">
                                        {{ $item->product?->judul() }}
                                    </a>
                                    <p class="tech mt-0.5 text-xs text-dim">
                                        {{ $item->variant?->nama() }}
                                        @if ($item->variant) · {{ $item->variant->sku_variant }} @endif
                                    </p>
                                    <p class="tech mt-2 text-sm text-slate-600 sm:hidden">{{ dolar($item->hargaSatuanUsd()) }}</p>

                                    @if ($maks <= 0)
                                        <p class="mt-1 text-xs text-danger">{{ __('site.product.out_of_stock') }}</p>
                                    @elseif ($item->melebihiStok())
                                        <p class="mt-1 text-xs text-warn">
                                            {{ __('site.cart.stock_reduced', ['name' => $item->product?->judul(), 'count' => $maks]) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:justify-center">
                                    <div class="flex items-center">
                                        <button type="button" class="btn-icon h-11 w-11 border border-line"
                                                wire:click="ubahJumlah({{ $item->id }}, {{ $item->quantity - 1 }})">
                                            <x-ikon name="minus" :size="15" />
                                            <span class="visually-hidden">{{ __('site.product.decrease_qty') }}</span>
                                        </button>

                                        <span class="tech w-9 text-center">{{ $item->quantity }}</span>

                                        <button type="button" class="btn-icon h-11 w-11 border border-line"
                                                wire:click="ubahJumlah({{ $item->id }}, {{ $item->quantity + 1 }})"
                                                @disabled($item->quantity >= $maks)>
                                            <x-ikon name="plus" :size="15" />
                                            <span class="visually-hidden">{{ __('site.product.increase_qty') }}</span>
                                        </button>
                                    </div>

                                    <button type="button" class="btn-icon h-11 w-11 text-danger sm:hidden"
                                            wire:click="hapusItem({{ $item->id }})"
                                            wire:confirm="{{ __('site.cart.remove') }}?">
                                        <x-ikon name="trash" :size="17" />
                                        <span class="visually-hidden">{{ __('site.cart.remove') }}</span>
                                    </button>
                                </div>

                                <div class="col-span-2 flex items-center justify-between gap-2 sm:col-span-1 sm:flex-col sm:items-end">
                                    <p class="tech font-medium text-slate-900">{{ dolar($item->subtotalUsd()) }}</p>
                                    <p class="tech text-[11px] text-slate-400 sm:mt-1">{{ dolar($item->hargaSatuanUsd()) }} / {{ __('site.product.quantity') }}</p>

                                    <button type="button" class="btn-icon hidden h-9 w-9 text-danger sm:inline-flex"
                                            wire:click="hapusItem({{ $item->id }})"
                                            wire:confirm="{{ __('site.cart.remove') }}?">
                                        <x-ikon name="trash" :size="15" />
                                        <span class="visually-hidden">{{ __('site.cart.remove') }}</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('front.products.index') }}" class="btn btn-ghost mt-4">
                        <x-ikon name="chevron-left" :size="16" />
                        {{ __('site.cart.continue_shopping') }}
                    </a>
                </div>

                {{-- Lembar ringkasan. --}}
                <aside class="border-t-4 border-slate-900 bg-white p-5 shadow-[0_18px_50px_-46px_rgb(15_23_42/0.6)] lg:sticky lg:top-28 lg:p-6">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="part-no">02 / {{ __('site.checkout.summary') }}</p>
                        <span class="tech text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">{{ \App\Support\HargaDolar::MATA }}</span>
                    </div>

                    <div class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('site.cart.subtotal') }}</span>
                            <span class="tech">{{ dolar($ringkasan['subtotal']) }}</span>
                        </div>

                        @if ($ringkasan['diskon'] > 0)
                            <div class="flex justify-between text-ok">
                                <span>{{ __('site.cart.discount') }}</span>
                                <span class="tech">-{{ dolar($ringkasan['diskon']) }}</span>
                            </div>
                        @endif

                        @if ($ringkasan['ongkir'] > 0)
                            <div class="flex justify-between">
                                <span class="text-muted">{{ __('site.cart.shipping') }}</span>
                                <span class="tech">{{ dolar($ringkasan['ongkir']) }}</span>
                            </div>
                        @endif

                        @if ($ringkasan['pajak'] > 0)
                            <div class="flex justify-between">
                                <span class="text-muted">{{ __('site.cart.tax') }}</span>
                                <span class="tech">{{ dolar($ringkasan['pajak']) }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="measure-line my-4"></div>

                    <div class="flex items-baseline justify-between">
                        <span class="font-semibold">{{ __('site.cart.total') }}</span>
                        <span class="tech text-2xl font-bold text-accent">{{ dolar($ringkasan['total']) }}</span>
                    </div>

                    <div class="measure-line my-4"></div>

                    <label class="label" for="kupon">{{ __('site.cart.coupon') }}</label>
                    <div class="flex gap-2">
                        <input id="kupon" type="text" class="field uppercase" wire:model="kodeKupon"
                               autocomplete="off" placeholder="{{ __('site.cart.coupon') }}">
                        <button type="button" class="btn btn-outline flex-none" wire:click="terapkanKupon">
                            {{ __('site.cart.apply_coupon') }}
                        </button>
                    </div>

                    @if ($ringkasan['kupon'])
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                            <span class="text-ok">{{ $ringkasan['kupon']->code }}</span>
                            <button type="button" class="inline-flex min-h-[44px] items-center text-muted underline hover:text-danger" wire:click="lepasKupon">
                                {{ __('site.cart.coupon_remove') }}
                            </button>
                        </div>
                    @endif

                    <div class="measure-line my-4"></div>

                    <label class="label" for="catatan">{{ __('site.cart.note') }}</label>
                    <textarea id="catatan" rows="2" class="field mt-1"
                              wire:model.blur="catatan" maxlength="500"
                              placeholder="{{ __('site.cart.note_hint') }}"></textarea>

                    <button type="button" class="btn btn-primary mt-6 w-full" wire:click="lanjutCheckout">
                        {{ __('site.cart.checkout') }}
                    </button>
                </aside>
            </div>
        @endif
    </div>
</div>
