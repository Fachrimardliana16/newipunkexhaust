@php
    /** @var \App\Support\Pengaturan $toko */
    $kategoriNav = \App\Support\CacheKatalog::ingat(
        'navbar.kategori',
        ['limit' => 8, 'bahasa' => app()->getLocale()],
        600,
        fn () => \App\Models\Category::query()->aktif()->terurut()->take(8)->get(),
    );

    $menuUtama = [
        ['pola' => 'front.home', 'label' => __('site.nav.home'), 'rute' => route('front.home')],
        ['pola' => 'front.products.index', 'label' => __('site.nav.products'), 'rute' => route('front.products.index')],
        ['pola' => 'front.gallery', 'label' => __('site.nav.gallery'), 'rute' => route('front.gallery')],
        ['pola' => 'front.about', 'label' => __('site.nav.about'), 'rute' => route('front.about')],
        ['pola' => 'front.contact', 'label' => __('site.nav.contact'), 'rute' => route('front.contact')],
        ['pola' => 'front.track', 'label' => __('site.order.track'), 'rute' => route('front.track')],
    ];

    $aktif = fn (string $pola) => request()->routeIs($pola);
@endphp

{{-- Satu bilah putih lengket untuk seluruh halaman.

     Kaca hanya dipakai di sini (satu elemen). Drawer dan panel pencarian
     berada DI LUAR <header> karena backdrop-filter membuat containing block
     baru untuk position:fixed; bila diletakkan di dalam, overlay tidak akan
     menutupi layar.

     Kelas `race-navbar`, `navbar-melayang`, dan `navbar-sembunyi` dibaca
     resources/js/app.js. Jangan diganti tanpa memperbarui berkas itu. --}}
<div x-data="{
        menu: false,
        cari: false,
        tutupMenu() {
            this.menu = false;
            this.$nextTick(() => { if (this.$refs.tombolMenu) this.$refs.tombolMenu.focus(); });
        },
        bukaCari() {
            if (this.cari) return;
            this.cari = true;
            try { history.pushState({ cari: true }, '', '#search'); } catch (e) {}
        },
        tutupCari() {
            this.cari = false;
            this.$nextTick(() => { if (this.$refs.tombolCari) this.$refs.tombolCari.focus(); });

            if (history.state && history.state.cari) {
                history.back();
            }
        },
        tutupDariSejarah() {
            if (!this.cari) return;
            this.cari = false;
            this.$nextTick(() => { if (this.$refs.tombolCari) this.$refs.tombolCari.focus(); });
        }
     }"
     x-effect="document.body.style.overflow = (menu || cari) ? 'hidden' : ''"
     x-init="window.addEventListener('popstate', () => { if (!(history.state && history.state.cari)) tutupDariSejarah(); })">

    <header class="race-navbar">
        <div class="container-page navbar-bilah !gap-1.5 !px-3 sm:!gap-3 sm:!px-4">

            <a href="{{ route('front.home') }}" wire:navigate
               class="mr-auto flex min-w-0 items-center py-1"
               aria-label="{{ $toko->teks('site_name', __('site.brand.fallback_name')) }}">
                <x-merek />
            </a>

            <nav class="navbar-menu hidden lg:flex" aria-label="{{ __('site.nav.menu') }}">
                @foreach ($menuUtama as $menu)
                    <a href="{{ $menu['rute'] }}" wire:navigate
                       class="navbar-tautan {{ $aktif($menu['pola']) ? 'is-aktif' : '' }}"
                       @if ($aktif($menu['pola'])) aria-current="page" @endif>
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-0 sm:gap-2">
                <button type="button"
                        class="btn-icon"
                        data-aksi="ganti-tema"
                        aria-pressed="false"
                        title="{{ __('site.nav.theme') }}">
                    <span data-tema-ikon="terang"><x-ikon name="sun" /></span>
                    <span data-tema-ikon="gelap" class="hidden"><x-ikon name="moon" /></span>
                    <span class="visually-hidden">{{ __('site.nav.theme') }}</span>
                </button>

                <button type="button"
                        x-ref="tombolCari"
                        class="btn-icon"
                        @click="bukaCari()"
                        title="{{ __('site.nav.search') }}">
                    <x-ikon name="search" />
                    <span class="visually-hidden">{{ __('site.nav.open_search') }}</span>
                </button>

                <a href="{{ route('front.liked') }}" wire:navigate
                   class="btn-icon"
                   title="{{ __('site.nav.liked') }}">
                    <x-ikon name="heart" />
                    <span class="visually-hidden">{{ __('site.nav.liked') }}</span>
                </a>

                <a href="{{ route('front.cart') }}" wire:navigate
                   class="btn-icon relative"
                   title="{{ __('site.nav.cart') }}">
                    <x-ikon name="cart" />
                    <livewire:front.jumlah-keranjang wire:key="badge-atas" />
                    <span class="visually-hidden">{{ __('site.nav.open_cart') }}</span>
                </a>

                <button type="button"
                        x-ref="tombolMenu"
                        class="btn-icon lg:hidden"
                        @click="menu = true"
                        :aria-expanded="menu ? 'true' : 'false'"
                        aria-controls="drawer-menu">
                    <x-ikon name="menu" />
                    <span class="visually-hidden">{{ __('site.nav.open_menu') }}</span>
                </button>
            </div>
        </div>
    </header>

    {{-- Drawer navigasi ponsel. --}}
    <div id="drawer-menu"
         x-show="menu" x-cloak
         class="fixed inset-0 z-50 lg:hidden"
         role="dialog" aria-modal="true" aria-labelledby="drawer-menu-judul"
         @keydown.escape.window="if (menu) tutupMenu()"
         x-init="$watch('menu', function (buka) {
             if (buka) { $nextTick(function () { if ($refs.drawerTutup) $refs.drawerTutup.focus(); }); }
         })">
        <div class="absolute inset-0 bg-slate-900/50" @click="tutupMenu()" x-transition.opacity></div>

        <div x-ref="drawerPanel"
             class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col border-r border-slate-200 bg-white"
             @keydown.tab="jebakFokus($event, $refs.drawerPanel)"
             x-transition:enter="transition-transform duration-200"
             x-transition:enter-start="-translate-x-full"
             x-transition:leave="transition-transform duration-150"
             x-transition:leave-end="-translate-x-full">

            <div class="flex h-16 flex-none items-center justify-between border-b border-slate-200 px-4">
                <span id="drawer-menu-judul" class="part-no">{{ __('site.nav.menu') }}</span>
                <button type="button" class="btn-icon" x-ref="drawerTutup" @click="tutupMenu()">
                    <x-ikon name="close" />
                    <span class="visually-hidden">{{ __('site.nav.close') }}</span>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto p-3" aria-label="{{ __('site.nav.menu') }}">
                <a href="{{ route('front.home') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold {{ $aktif('front.home') ? 'bg-accent-soft text-accent-hover' : 'text-ink hover:bg-slate-50' }}">
                    <x-ikon name="home" /> {{ __('site.nav.home') }}
                </a>
                <a href="{{ route('front.products.index') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold {{ $aktif('front.products.index') ? 'bg-accent-soft text-accent-hover' : 'text-ink hover:bg-slate-50' }}">
                    <x-ikon name="grid" /> {{ __('site.nav.products') }}
                </a>
                <a href="{{ route('front.gallery') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold {{ $aktif('front.gallery') ? 'bg-accent-soft text-accent-hover' : 'text-ink hover:bg-slate-50' }}">
                    <x-ikon name="grid" /> {{ __('site.nav.gallery') }}
                </a>
                <a href="{{ route('front.liked') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold {{ $aktif('front.liked') ? 'bg-accent-soft text-accent-hover' : 'text-ink hover:bg-slate-50' }}">
                    <x-ikon name="heart" /> {{ __('site.nav.liked') }}
                </a>

                @if ($kategoriNav->isNotEmpty())
                    <div class="measure-line my-3"></div>
                    <p class="part-no mb-1 px-3">{{ __('site.nav.categories') }}</p>

                    @foreach ($kategoriNav as $kat)
                        <a href="{{ route('front.products.index', ['kategori' => $kat->slug]) }}"
                           wire:navigate @click="menu = false"
                           class="flex min-h-[44px] items-center gap-2 rounded-lg px-3 text-sm text-slate-600 hover:bg-slate-50 hover:text-ink">
                            <x-ikon name="tag" :size="16" /> {{ $kat->nama() }}
                        </a>
                    @endforeach
                @endif

                <div class="measure-line my-3"></div>

                <a href="{{ route('front.about') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold text-ink hover:bg-slate-50">
                    <x-ikon name="info" /> {{ __('site.nav.about') }}
                </a>
                <a href="{{ route('front.contact') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold text-ink hover:bg-slate-50">
                    <x-ikon name="phone" /> {{ __('site.nav.contact') }}
                </a>
                <a href="{{ route('front.track') }}" wire:navigate @click="menu = false"
                   class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-base font-semibold text-ink hover:bg-slate-50">
                    <x-ikon name="box" /> {{ __('site.order.track') }}
                </a>
            </nav>
        </div>
    </div>

    {{-- Panel pencarian layar penuh. --}}
    <div x-show="cari" x-cloak
         class="fixed inset-0 z-50 h-[100dvh] overflow-y-auto overscroll-contain bg-white"
         role="dialog" aria-modal="true" aria-labelledby="panel-cari-judul"
         @keydown.escape.window="if (cari) tutupCari()"
         @keydown.tab="jebakFokus($event, $refs.panelCari)"
         x-init="$watch('cari', function (buka) {
             if (buka) {
                 $nextTick(function () {
                     var input = $refs.panelCari && $refs.panelCari.querySelector('input');
                     if (input) input.focus();
                 });
             }
         })">
        <div x-ref="panelCari" class="container-page py-4">
            <div class="flex items-center gap-2 border-b border-slate-200 pb-3">
                <span id="panel-cari-judul" class="part-no">{{ __('site.nav.search') }}</span>
                <button type="button" class="btn-icon ml-auto" @click="tutupCari()">
                    <x-ikon name="close" />
                    <span class="visually-hidden">{{ __('site.nav.close') }}</span>
                </button>
            </div>

            <livewire:front.search />
        </div>
    </div>
</div>
