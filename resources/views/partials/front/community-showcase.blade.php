@php
    // Galeri mandiri: item berasal dari tabel gallery_items, bukan produk.
    $tampil = ($galeri ?? collect())->take(5);
    $utama = $tampil->first();
    $sisanya = $tampil->skip(1);
@endphp

@if ($tampil->isNotEmpty())
    <section id="galeri" class="border-b border-slate-200 bg-slate-50 py-12 lg:py-24">
        <div class="container-page">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="part-no">03 / {{ __('site.home.community_eyebrow') }}</p>
                    <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ __('site.home.community_title') }}
                    </h2>
                    <p class="mt-3 max-w-xl text-base text-slate-600">
                        {{ __('site.home.community_subtitle') }}
                    </p>
                </div>

                <div class="flex items-center gap-4">
                    <span class="tech text-xs text-slate-500">
                        {{ __('site.home.gallery_photos', ['count' => $tampil->count()]) }}
                    </span>
                    <a href="{{ route('front.gallery') }}" wire:navigate
                       class="inline-flex min-h-[44px] items-center text-sm font-semibold text-tech underline-offset-4 hover:underline">
                        {{ __('site.home.view_all_gallery') }}
                    </a>
                </div>
            </div>

            {{-- Foto utama selebar kontainer. --}}
            @if ($utama)
                <a href="{{ route('front.gallery.show', $utama) }}" wire:navigate
                   class="group relative mt-6 block overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                    <div class="aspect-[4/3] sm:aspect-[16/9] lg:aspect-[21/9]">
                        <img src="{{ $utama->url('full') }}"
                             srcset="{{ $utama->url('card') }} 640w, {{ $utama->url('full') }} 1600w"
                             sizes="(min-width: 1024px) 92vw, 95vw"
                             width="{{ $utama->width ?: 1600 }}"
                             height="{{ $utama->height ?: 1200 }}"
                             alt="{{ $utama->alt_text ?: $utama->title }}"
                             loading="lazy" decoding="async"
                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]">

                        <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/35 to-transparent p-5 pt-20 sm:p-7">
                            <span class="inline-flex items-center rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-800">
                                {{ __('site.home.gallery_featured') }}
                            </span>

                            @if (filled($utama->category))
                                <p class="mt-3 text-[11px] font-bold uppercase tracking-[0.14em] text-white/75">
                                    {{ $utama->category }}
                                </p>
                            @endif

                            <p class="mt-1 text-lg font-extrabold tracking-tight text-white sm:text-2xl">
                                {{ $utama->title }}
                            </p>

                            <span class="mt-2 inline-flex items-center text-sm font-semibold text-white/90 underline-offset-4 group-hover:underline">
                                {{ __('site.product.view') }}
                            </span>
                        </div>
                    </div>
                </a>
            @endif

            @if ($sisanya->isNotEmpty())
                <div class="mt-3 grid grid-cols-2 gap-3 sm:mt-4 sm:grid-cols-4 sm:gap-4">
                    @foreach ($sisanya as $item)
                        <a href="{{ route('front.gallery.show', $item) }}" wire:navigate
                           class="galeri-kartu group flex flex-col">
                            <div class="aspect-[4/3] overflow-hidden">
                                <img src="{{ $item->url('card') }}"
                                     srcset="{{ $item->url('thumb') }} 320w, {{ $item->url('card') }} 640w"
                                     sizes="(min-width: 1024px) 23vw, 45vw"
                                     width="{{ $item->width ?: 640 }}"
                                     height="{{ $item->height ?: 480 }}"
                                     alt="{{ $item->alt_text ?: $item->title }}"
                                     loading="lazy" decoding="async">
                            </div>

                            <div class="border-t border-slate-200 p-3">
                                @if (filled($item->category))
                                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-tech">{{ $item->category }}</p>
                                @endif
                                <p class="mt-1 truncate text-sm font-semibold text-slate-900 transition group-hover:text-accent-hover">
                                    {{ $item->title }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
