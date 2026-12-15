@php
    /** @var \App\Support\Pengaturan $toko */
    $tahun = now()->year;

    $batasFooter = max(2, (int) config('iksan.home.footer_categories', 4));

    $kategoriFooter = \App\Support\CacheKatalog::ingat(
        'footer.kategori',
        ['limit' => $batasFooter, 'bahasa' => app()->getLocale()],
        600,
        fn () => \App\Models\Category::query()
            ->aktif()
            ->terurut()
            // Kategori tanpa produk terbit dijawab 404 oleh halaman kategori;
            // jangan tautkan dari footer.
            ->whereHas('products', fn ($q) => $q->terbit())
            ->take($batasFooter)
            ->get(),
    );

    $daftarEkspedisi = \App\Models\Courier::aktifNama();

    // Rekening manual disimpan sebagai JSON {bank, nomor, atas_nama}.
    // Dibaca lewat model karena barisnya terenkripsi.
    $rekening = \App\Models\Setting::query()->where('key', 'manual_bank_accounts')->first()?->larik() ?? [];

    $daftarBank = [];
    foreach ($rekening as $b) {
        if (is_array($b) && filled($b['bank'] ?? null)) {
            $daftarBank[] = (string) $b['bank'];
        }
    }
    $daftarBank = array_values(array_unique($daftarBank));

    // Metode pembayaran di footer mengikuti mode aktif di pengaturan, bukan
    // selalu menampilkan daftar rekening manual.
    $modeBayar = $toko->teks('payment_mode', 'manual');
    $daftarPembayaran = in_array($modeBayar, ['paypal', 'both'], true) ? ['PayPal'] : [];
    if (in_array($modeBayar, ['manual', 'both'], true)) {
        $daftarPembayaran = array_merge($daftarPembayaran, $daftarBank);
    }
    $daftarPembayaran = array_values(array_unique($daftarPembayaran));

    $namaToko = $toko->teks('site_name', __('site.brand.fallback_name'));
    $sosial = $toko->mediaSosial();
@endphp

{{-- Footer terang. Semua data kontak, bank, dan ekspedisi berasal dari
     pengaturan; baris yang kosong tidak dirender supaya tidak ada janji
     yang tidak bisa dipenuhi. --}}
<footer class="footer-karbon relative mt-10 lg:mt-28">
    <div class="livery-garis" aria-hidden="true"></div>

    <div class="container-page py-10 lg:py-16">

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[1.5fr_1fr_1fr_1.2fr] lg:gap-10">

            <div>
                <a href="{{ route('front.home') }}" wire:navigate
                   class="inline-flex items-center"
                   aria-label="{{ $namaToko }}">
                    <x-merek ukuran="footer" :terang="true" />
                </a>

                <p class="mt-3 max-w-xs text-sm leading-relaxed text-slate-400">
                    {{ $toko->teks('site_tagline', __('site.brand.tagline')) }}
                </p>

                @if (filled($toko->teks('address_full')))
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-slate-400">
                        {{ $toko->teks('address_full') }}
                    </p>
                @endif
            </div>

            {{-- Kolom navigasi: terbuka di desktop, akordeon di ponsel.
                 Markup dipisah karena <details> yang tertutup tetap
                 menyembunyikan isinya walau anaknya dipaksa display:block. --}}
            <div class="hidden lg:block">
                <p class="part-no">{{ __('site.footer.navigation') }}</p>
                @include('partials.front.footer-menu')
            </div>

            <details class="group lg:hidden">
                <summary class="part-no flex min-h-[52px] cursor-pointer list-none items-center justify-between">
                    {{ __('site.footer.navigation') }}
                    <x-ikon name="chevron-down" :size="16" class="text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                @include('partials.front.footer-menu')
            </details>

            <div class="hidden lg:block">
                <p class="part-no">{{ __('site.footer.categories') }}</p>
                @include('partials.front.footer-kategori')
            </div>

            <details class="group lg:hidden">
                <summary class="part-no flex min-h-[52px] cursor-pointer list-none items-center justify-between">
                    {{ __('site.footer.categories') }}
                    <x-ikon name="chevron-down" :size="16" class="text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                @include('partials.front.footer-kategori')
            </details>

            <div class="hidden lg:block">
                <p class="part-no">{{ __('site.footer.contact') }}</p>
                @include('partials.front.footer-kontak')
            </div>

            <details class="group lg:hidden">
                <summary class="part-no flex min-h-[52px] cursor-pointer list-none items-center justify-between">
                    {{ __('site.footer.contact') }}
                    <x-ikon name="chevron-down" :size="16" class="text-slate-400 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                @include('partials.front.footer-kontak')
            </details>
        </div>

        @if ($daftarPembayaran !== [] || $daftarEkspedisi !== [])
            <div class="mt-8 flex flex-col gap-4 text-[length:var(--t-xs)] sm:flex-row sm:items-center sm:gap-8">
                @if ($daftarPembayaran !== [])
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="footer-label">{{ __('site.footer.payment_methods') }}</span>
                        @foreach ($daftarPembayaran as $bank)
                            <span class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 font-semibold text-slate-200">{{ $bank }}</span>
                        @endforeach
                    </div>
                @endif

                @if ($daftarEkspedisi !== [])
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="footer-label">{{ __('site.footer.couriers') }}</span>
                        @foreach ($daftarEkspedisi as $kurir)
                            <span class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 font-semibold text-slate-200">{{ $kurir }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-8 mb-4 h-px bg-white/10"></div>

        <div class="flex flex-col gap-2 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ $tahun }} {{ $namaToko }}. {{ __('site.footer.rights') }}</p>

            <div class="flex flex-wrap items-center gap-x-4">
                <a href="{{ route('front.track') }}" class="footer-tautan inline-flex min-h-[44px] items-center px-2 lg:hidden">{{ __('site.order.track') }}</a>
                <a href="{{ route('front.about') }}" class="footer-tautan inline-flex min-h-[44px] items-center px-2 lg:hidden">{{ __('site.nav.about') }}</a>
                <a href="{{ route('front.pages.show', 'privacy-policy') }}" class="footer-tautan inline-flex min-h-[44px] items-center px-2">{{ __('site.footer.privacy') }}</a>
                <a href="{{ route('front.pages.show', 'terms-and-conditions') }}" class="footer-tautan inline-flex min-h-[44px] items-center px-2">{{ __('site.footer.terms') }}</a>
            </div>
        </div>

        {{-- Ruang untuk dua lapisan melayang di halaman produk (bar aksi +
             navigasi bawah). Tingginya diturunkan dari variabel, bukan angka
             mati, supaya perubahan tinggi navigasi tidak membuatnya meleset. --}}
        @if (request()->routeIs('front.products.show'))
            <div class="lg:hidden"
                 style="height: calc(var(--h-navbawah, 64px) + 104px)"
                 aria-hidden="true"></div>
        @endif
    </div>
</footer>
