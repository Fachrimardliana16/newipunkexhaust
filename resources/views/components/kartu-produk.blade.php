@props(['produk', 'suka' => []])

{{--
    Kartu produk.

    Seluruh badan kartu adalah satu tautan (lapisan absolut). Elemen yang
    punya tindakan sendiri, yaitu tombol suka dan tombol tambah keranjang,
    dinaikkan di atas lapisan itu.

    Hirarki kartu: gambar, kategori, judul dua baris, harga, lalu satu tombol
    tambah. Tidak ada panah dekoratif: satu-satunya aksi di kartu adalah
    menambah barang atau membuka produk.
--}}
@php
    /** @var \App\Models\Product $produk */
    $media = $produk->gambarUtama();
    $adaStok = $produk->adaStok();
    $harga = \App\Support\HargaDolar::mulai($produk);
    $jumlahVarian = $produk->variants->where('is_active', true)->count();
    $tujuan = route('front.products.show', $produk);
    $varianPertama = $produk->variants->where('is_active', true)->first();

    $ambangTipis = max(1, (int) \App\Support\Pengaturan::instance()->angka('low_stock_threshold', 3));
    $stokTotal = $adaStok ? $produk->totalStok() : 0;

    $statusStok = ! $adaStok
        ? 'habis'
        : ($stokTotal <= $ambangTipis ? 'tipis' : 'ada');

    $disukai = (bool) ($suka['disukai'][$produk->id] ?? false);
    $jumlahSuka = (int) ($suka['hitungan'][$produk->id] ?? 0);
@endphp

<article class="plate plate-interaktif group relative flex h-full flex-col overflow-hidden">

    <a href="{{ $tujuan }}" wire:navigate
       class="absolute inset-0 z-0"
       aria-label="{{ $produk->judul() }}">
        <span class="visually-hidden">{{ $produk->judul() }}</span>
    </a>

    <div class="relative z-0 aspect-square overflow-hidden bg-slate-50 p-2">
        @if ($media)
            <img src="{{ $media->url('card') }}"
                 srcset="{{ $media->url('thumb') }} 320w, {{ $media->url('card') }} 640w, {{ $media->url('full') }} 1600w"
                 sizes="(min-width: 1280px) 294px, (min-width: 1024px) calc(25vw - 27px), calc(50vw - 24px)"
                 width="{{ $media->width ?: 640 }}" height="{{ $media->height ?: 480 }}"
                 alt="{{ $media->alt() }}"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-contain transition-transform duration-500 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full w-full items-center justify-center text-slate-400">
                <x-ikon name="image" :size="32" />
            </div>
        @endif

        <div class="pointer-events-none absolute left-2 top-2 z-10 flex flex-col items-start gap-1">
            @if ($statusStok === 'habis')
                <span class="badge badge-danger">
                    {{ __('site.product.out_of_stock') }}
                </span>
            @elseif ($statusStok === 'tipis')
                <span class="badge badge-warn">
                    {{ __('site.product.low_stock') }} · {{ $stokTotal }}
                </span>
            @endif

            @if ($jumlahVarian > 1)
                <span class="badge badge-steel">
                    {{ $jumlahVarian }} {{ __('site.product.variant') }}
                </span>
            @endif
        </div>

        <div class="absolute right-2 top-2 z-20">
            <livewire:front.suka-produk
                :produk-id="$produk->id"
                :disukai="$disukai"
                :jumlah="$jumlahSuka"
                :key="'suka-'.$produk->id" />
        </div>
    </div>

    <div class="flex flex-1 flex-col p-3 lg:p-4">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-tech">
            {{ $produk->category?->nama() }}
        </p>

        {{-- h2, bukan h3: di /produk dan /kategori tidak ada h2 di antara h1
             halaman dan grid ini. Dua baris tetap supaya kartu sejajar. --}}
        <h2 class="mt-1 line-clamp-2 min-h-[2.6em] text-[length:var(--t-sm)] font-semibold leading-snug text-slate-900 lg:text-base">
            <span class="pointer-events-none">{{ $produk->judul() }}</span>
        </h2>

        <div class="mt-auto pt-3">
            <p class="pointer-events-none flex items-baseline gap-1.5">
                @if ($jumlahVarian > 1)
                    <span class="text-[length:var(--t-2xs)] text-slate-500">{{ \App\Support\HargaDolar::labelDari() }}</span>
                @endif
                <span class="tech text-base font-bold tabular-nums text-accent lg:text-lg">{{ dolar($harga) }}</span>
            </p>

            @if ($adaStok && $varianPertama !== null)
                <div class="relative z-10 mt-2.5">
                    <livewire:front.tambah-keranjang-cepat
                        :varian-id="$varianPertama->id"
                        :key="'cepat-'.$produk->id" />
                </div>
            @else
                <a href="{{ $tujuan }}" wire:navigate
                   class="btn btn-outline relative z-10 mt-2.5 w-full">
                    {{ __('site.product.out_of_stock') }}
                </a>
            @endif
        </div>
    </div>
</article>
