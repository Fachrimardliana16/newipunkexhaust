@php
    $aktif = fn (string $pola) => request()->routeIs($pola);

    // Lima slot navigasi bawah. Slot ketiga memakai hati karena halaman
    // "produk disukai" sekarang ada; kontak tetap tersedia di drawer dan footer.
    $slotNav = [
        ['nama' => 'home', 'pola' => 'front.home', 'rute' => route('front.home'), 'label' => __('site.nav.home')],
        ['nama' => 'grid', 'pola' => 'front.products.*', 'rute' => route('front.products.index'), 'label' => __('site.nav.products')],
        ['nama' => 'heart', 'pola' => 'front.liked', 'rute' => route('front.liked'), 'label' => __('site.nav.liked')],
        ['nama' => 'search', 'pola' => null, 'rute' => null, 'label' => __('site.nav.search')],
        ['nama' => 'cart', 'pola' => 'front.cart*', 'rute' => route('front.cart'), 'label' => __('site.nav.cart')],
    ];
@endphp

<div class="nav-bawah lg:hidden">
    <nav class="nav-bawah__grid" aria-label="{{ __('site.nav.menu') }}">
        @foreach ($slotNav as $slot)
            @php $isAktif = $slot['pola'] !== null && $aktif($slot['pola']); @endphp

            @if ($slot['rute'] === null)
                <button type="button"
                        data-aksi="buka-cari"
                        class="nav-bawah__slot">
                    <span class="relative inline-flex">
                        <x-ikon :name="$slot['nama']" :size="20" />
                    </span>
                    <span class="nav-bawah__label">{{ $slot['label'] }}</span>
                    <span class="visually-hidden">{{ __('site.nav.open_search') }}</span>
                </button>
                @continue
            @endif

            <a href="{{ $slot['rute'] }}"
               wire:navigate
               aria-current="{{ $isAktif ? 'page' : 'false' }}"
               class="nav-bawah__slot {{ $isAktif ? 'is-aktif' : '' }}">
                <span class="relative inline-flex">
                    <x-ikon :name="$slot['nama']" :size="20" />

                    @if ($slot['nama'] === 'cart')
                        <livewire:front.jumlah-keranjang :key="'badge-bawah-'.$slot['nama']" />
                    @endif
                </span>

                <span class="nav-bawah__label">{{ $slot['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>
