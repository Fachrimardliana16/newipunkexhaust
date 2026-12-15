<div>
    @php
        /** @var \App\Support\Pengaturan $toko */
        $toko = $toko ?? \App\Support\Pengaturan::instance();
        $judul = __('site.home.gallery_title');
        $deskripsi = __('site.home.gallery_subtitle');
    @endphp

    <section class="border-b border-slate-200 bg-slate-50">
        <div class="container-page py-10 sm:py-14 lg:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                        <p class="part-no">01 / {{ __('site.home.community_eyebrow') }}</p>
                    </div>
                    <h1 class="mt-4 max-w-3xl text-4xl leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                        {{ $judul }}
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-600">
                        {{ $deskripsi }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <span class="tech text-xs text-slate-500">
                        {{ __('site.home.gallery_photos', ['count' => $produk->count()]) }}
                    </span>
                    <a href="{{ route('front.products.index') }}" wire:navigate
                       class="inline-flex min-h-[44px] items-center text-sm font-semibold text-tech underline-offset-4 hover:underline">
                        {{ __('site.home.view_all_products') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10 lg:py-16">
        <div class="container-page">
            @if ($produk->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
                    @foreach ($produk as $item)
                        @php
                            $foto = $item->media->first();
                            $nama = $item->judul();
                            $kategori = $item->category?->nama();
                        @endphp

                        <a href="{{ route('front.products.show', $item) }}" wire:navigate
                           class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-accent">
                            <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                                <img src="{{ $foto->url('card') }}"
                                     srcset="{{ $foto->url('thumb') }} 320w, {{ $foto->url('card') }} 640w, {{ $foto->url('full') }} 1600w"
                                     sizes="(min-width: 1024px) 23vw, (min-width: 640px) 31vw, 46vw"
                                     width="{{ $foto->width ?: 640 }}"
                                     height="{{ $foto->height ?: 480 }}"
                                     alt="{{ $foto->alt() ?: $nama }}"
                                     loading="lazy" decoding="async"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]">
                            </div>

                            <div class="flex flex-1 flex-col border-t border-slate-200 p-3">
                                @if ($kategori)
                                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-tech">{{ $kategori }}</p>
                                @endif
                                <p class="mt-1 line-clamp-2 text-sm font-semibold text-slate-900 transition group-hover:text-accent-hover">
                                    {{ $nama }}
                                </p>
                                <span class="mt-2 inline-flex items-center text-xs font-semibold text-accent">
                                    {{ __('site.product.view') }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center text-sm text-slate-600">
                    No gallery photos yet.
                </p>
            @endif
        </div>
    </section>
</div>
