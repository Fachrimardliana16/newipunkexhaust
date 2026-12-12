<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Data terstruktur (JSON-LD) tingkat situs untuk SEO dan GEO.
 *
 * SEO: memberi mesin pencari fakta yang dapat ditampilkan langsung — nama toko,
 * alamat, jam buka, nomor telepon, dan daftar halaman utama. Tanpa ini, mesin
 * pencari menebak dari teks bebas, dan tebakan itu sering salah (jam buka
 * tertukar dengan jam pengiriman, nomor telepon terbaca sebagai nomor lain).
 *
 * GEO (Generative Engine Optimization): mesin jawaban — ChatGPT, Perplexity,
 * Gemini, AI Overviews — mengambil kalimat dari halaman yang menjawab pertanyaan
 * secara eksplisit. `@type: Store` + `LocalBusiness` + `FAQPage` memberi mereka
 * potongan yang tinggal dikutip, alih-alih menyusun ulang dari menu navigasi.
 *
 * Yang ditulis di sini HANYA fakta yang benar-benar ada di basis data. Data
 * terstruktur yang tidak cocok dengan isi halaman membuat situs kehilangan
 * kepercayaan mesin pencari, dan itu jauh lebih merugikan daripada tidak punya
 * data terstruktur sama sekali.
 */
class DataTerstruktur
{
    /** Kunci cache; dinaikkan versi katalog akan membatalkannya juga. */
    private const KUNCI = 'seo:data-terstruktur';

    /**
     * Grafik JSON-LD untuk satu halaman.
     *
     * @param  array{judul?: string, deskripsi?: string, kanonikal?: string, tipe?: string, faq?: array<array-key, mixed>}  $meta
     * @return array<string, mixed>
     */
    public static function untuk(array $meta = [], ?Product $produk = null): array
    {
        $simpul = [];

        // Toko: dipasang di SEMUA halaman. Mesin jawaban sering mengutip satu
        // halaman produk tanpa pernah membuka beranda, jadi identitas toko
        // harus ikut di setiap halaman, bukan hanya di beranda.
        $simpul[] = self::toko();

        if ($produk !== null) {
            // Data produk sudah ditangani partial data-terstruktur (dengan
            // penawaran per varian). Yang ditambahkan di sini hanya jalur
            // navigasi, supaya mesin pencari tahu posisi halaman ini.
            $simpul[] = self::remah($produk);
        }

        if (isset($meta['faq']) && $meta['faq'] !== []) {
            $simpul[] = self::faq($meta['faq']);
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $simpul,
        ];
    }

    /**
     * Storefront: daftar produk di SATU halaman katalog (ItemList).
     *
     * Halaman katalog yang memuat 12 produk tetapi tidak menyatakan dirinya
     * sebagai daftar membuat mesin pencari memperlakukannya sebagai halaman
     * biasa — produk-produk di dalamnya tidak terhubung sebagai koleksi, dan
     * mesin jawaban tidak punya bahan untuk menjawab "knalpot apa saja yang
     * dijual di toko ini".
     *
     * Urutannya mengikuti urutan tampil di halaman, dan `numberOfItems` diisi
     * jumlah yang benar-benar dirender, bukan jumlah seluruh katalog.
     *
     * @param  Collection<int, Product>|LengthAwarePaginator  $daftar
     */
    public static function daftarProduk($daftar, string $nama): array
    {
        $butir = [];
        $posisi = 1;

        foreach ($daftar as $produk) {
            $item = [
                '@type' => 'ListItem',
                'position' => $posisi++,
                'url' => url('/products/'.$produk->slug),
                'name' => $produk->judul(),
            ];

            $item['item'] = [
                '@type' => 'Product',
                'name' => $produk->judul(),
                'url' => url('/products/'.$produk->slug),
                'sku' => $produk->sku,
            ];

            $butir[] = $item;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $nama,
            'numberOfItems' => count($butir),
            'itemListElement' => $butir,
        ];
    }

    /** Identitas toko lengkap, dibangun dari pengaturan yang benar-benar terisi. */
    public static function toko(): array
    {
        /* Kunci cache MEMUAT versi katalog.
         *
         * Sebelumnya kuncinya tetap ('seo:data-terstruktur') dengan umur 30
         * menit, sehingga blok ini tidak ikut batal ketika admin menonaktifkan
         * kategori — `knowsAbout` masih menyebut kategori yang sudah hilang
         * sampai setengah jam kemudian. Sekarang versi ikut di kunci, jadi
         * tandaiBerubah() membatalkannya bersama cache katalog lain. */
        return Cache::remember(
            self::KUNCI.':v'.CacheKatalog::versi(),
            now()->addMinutes(30),
            function (): array {
                $p = app(Pengaturan::class);

                $nama = $p->teks('site_name', 'Ipunk Exhaust');
                $deskripsi = $p->teks('site_description', '');

                $data = [
                    '@type' => ['Store', 'LocalBusiness'],
                    '@id' => url('/').'#toko',
                    'name' => $nama,
                    'url' => url('/'),
                    'description' => $deskripsi,
                ];

                // Logo: mesin pencari menampilkannya di panel pengetahuan, dan
                // hanya menerima URL absolut. Bila panel belum diisi, blok
                // logo DIHILANGKAN — memakai artwork merek lama berarti mesin
                // pencari menampilkan logo yang bukan milik toko ini.
                $logo = $p->teks('site_logo_light', '') ?: $p->teks('site_logo_dark', '');

                if (filled($logo)) {
                    $logoUrl = str_starts_with($logo, 'http')
                        ? $logo
                        : url(ProductMedia::urlMedia($logo) ?: $logo);

                    $data['logo'] = $logoUrl;
                    $data['image'] = $logoUrl;
                }

                $telepon = $p->teks('phone_number', '');

                if (filled($telepon)) {
                    $data['telephone'] = $telepon;
                }

                $surel = $p->teks('contact_email', '');

                if (filled($surel)) {
                    $data['email'] = $surel;
                }

                $alamat = $p->teks('address_full', '');

                if (filled($alamat)) {
                    $data['address'] = [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $alamat,
                        'addressCountry' => 'ID',
                    ];
                }

                // Koordinat: hanya bila benar-benar diisi. Koordinat 0,0 akan
                // menempatkan toko di Teluk Guinea.
                $lat = (float) $p->teks('maps_lat', '0');
                $lng = (float) $p->teks('maps_lng', '0');

                if ($lat !== 0.0 && $lng !== 0.0) {
                    $data['geo'] = [
                        '@type' => 'GeoCoordinates',
                        'latitude' => $lat,
                        'longitude' => $lng,
                    ];
                }

                $jam = self::jamBuka($p->teks('operational_hours', ''));

                if ($jam !== []) {
                    $data['openingHoursSpecification'] = $jam;
                }

                // Profil sosial yang benar-benar diisi — ini tautan identitas yang
                // dipakai mesin pencari untuk memastikan toko ini entitas yang sama
                // dengan akun Instagram/TikTok-nya.
                $sosial = [];

                foreach ([
                    'social_instagram', 'social_tiktok', 'social_facebook',
                    'social_youtube', 'social_shopee', 'social_tokopedia',
                ] as $kunci) {
                    $tautan = $p->teks($kunci, '');

                    if (filled($tautan) && str_starts_with($tautan, 'http')) {
                        $sosial[] = $tautan;
                    }
                }

                if ($sosial !== []) {
                    $data['sameAs'] = $sosial;
                }

                // Wilayah layanan: pengiriman domestik dan internasional.
                // Menyebut Indonesia saja bertentangan dengan alur checkout
                // luar negeri yang benar-benar tersedia.
                $data['areaServed'] = [
                    ['@type' => 'Country', 'name' => 'Indonesia'],
                    ['@type' => 'Place', 'name' => 'Worldwide'],
                ];

                // Dolar, bukan rupiah: harga yang dilihat pembeli di seluruh
                // situs sudah dolar, dan Google memakai `priceRange` ini untuk
                // potongan harga di hasil pencarian. Metode pembayaran harus
                // sama dengan yang benar-benar ditawarkan checkout.
                $data['currenciesAccepted'] = HargaDolar::MATA;
                $data['paymentAccepted'] = match ($p->teks('payment_mode', 'manual')) {
                    'paypal' => 'PayPal',
                    'both' => 'Bank Transfer, PayPal',
                    default => 'Bank Transfer',
                };

                /* ── Penanda untuk mesin jawaban (GEO) ────────────────────────
                 *
                 * `knowsAbout` adalah daftar topik yang benar-benar dikuasai
                 * penjual. Mesin jawaban memakainya untuk memutuskan apakah
                 * halaman ini layak dikutip ketika seseorang bertanya "knalpot
                 * racing untuk NMAX". Tanpa daftar ini, mesin hanya punya nama
                 * toko dan harus menebak dari isi halaman.
                 *
                 * Isinya diambil dari kategori katalog yang AKTIF, bukan ditulis
                 * mati di sini: bila pemilik menambah kategori baru, daftarnya ikut
                 * bertambah tanpa ada yang perlu ingat menyunting berkas ini.
                 *
                 * `priceRange` dipakai Google di panel pengetahuan dan sering
                 * muncul di ringkasan jawaban. Dihitung dari harga varian yang
                 * benar-benar dijual, bukan angka karangan.
                 */
                $topik = CacheKatalog::ingat(
                    'struktur.topik',
                    ['bahasa' => app()->getLocale()],
                    600,
                    fn () => Category::query()
                        ->aktif()
                        ->terurut()
                        ->limit(8)
                        ->get(['name_id', 'name_en'])
                        ->map(fn (Category $k): string => filled($k->name_en) ? (string) $k->name_en : (string) $k->name_id)
                        ->values()
                        ->all(),
                );

                if ($topik !== []) {
                    $data['knowsAbout'] = array_values($topik);
                }

                $rentang = CacheKatalog::ingat('struktur.harga', [], 600, function (): ?array {
                    $termurah = ProductVariant::query()
                        ->join('products', 'products.id', '=', 'product_variants.product_id')
                        ->where('products.is_published', true)
                        ->where('products.base_price_usd', '>', 0)
                        ->where('product_variants.is_active', true)
                        ->min(DB::raw('products.base_price_usd + coalesce(product_variants.price_adjustment_usd, 0)'));

                    $termahal = ProductVariant::query()
                        ->join('products', 'products.id', '=', 'product_variants.product_id')
                        ->where('products.is_published', true)
                        ->where('products.base_price_usd', '>', 0)
                        ->where('product_variants.is_active', true)
                        ->max(DB::raw('products.base_price_usd + coalesce(product_variants.price_adjustment_usd, 0)'));

                    if ($termurah === null || $termahal === null) {
                        return null;
                    }

                    return [(float) $termurah, (float) $termahal];
                });

                if ($rentang !== null) {
                    // Bentuk yang diminta schema.org: "$25.00 – $282.25".
                    // Nilai sudah USD dari kolom yang dikunci; tidak ada kurs
                    // yang boleh mengubahnya di sini.
                    $data['priceRange'] = sprintf(
                        '%s – %s',
                        HargaDolar::format($rentang[0]),
                        HargaDolar::format($rentang[1]),
                    );
                }

                return $data;
            });
    }

    /**
     * Ubah teks jam operasional bebas menjadi openingHoursSpecification.
     *
     * Menerima nama hari Indonesia DAN Inggris, karena panel dapat diisi
     * "Senin - Sabtu" maupun "Monday - Saturday". Sebelumnya hanya nama
     * Indonesia yang dikenali; teks Inggris jatuh ke cabang "tanpa rentang"
     * dan menghasilkan tujuh hari buka — termasuk Minggu yang sebenarnya tutup.
     *
     * Bila teks tidak dikenali, dikembalikan kosong. Lebih baik tidak ada jam
     * buka daripada jam buka yang salah.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function jamBuka(string $teks): array
    {
        if (trim($teks) === '') {
            return [];
        }

        $hari = [
            'senin' => 'Monday', 'monday' => 'Monday',
            'selasa' => 'Tuesday', 'tuesday' => 'Tuesday',
            'rabu' => 'Wednesday', 'wednesday' => 'Wednesday',
            'kamis' => 'Thursday', 'thursday' => 'Thursday',
            'jumat' => 'Friday', 'friday' => 'Friday',
            'sabtu' => 'Saturday', 'saturday' => 'Saturday',
            'minggu' => 'Sunday', 'sunday' => 'Sunday',
        ];

        $rendah = strtolower(str_replace(['–', '—'], '-', $teks));
        $nama = implode('|', array_keys($hari));

        preg_match('/(?:'.$nama.')\s*(?:-|to|sampai|s\/d|hingga)\s*(?:'.$nama.')/u', $rendah, $rentang);
        preg_match('/\b('.$nama.')\b/u', $rendah, $satuHari);

        // Jam: "08.00 - 17.00" atau "08:00 - 17:00", dengan AM/PM opsional.
        preg_match(
            '/(\d{1,2})[.:](\d{2})\s*(am|pm)?\s*(?:-|to|sampai|hingga)\s*(\d{1,2})[.:](\d{2})\s*(am|pm)?/i',
            $rendah,
            $waktu,
        );

        if ($waktu === []) {
            return [];
        }

        $buka = self::jam24($waktu[1], $waktu[2], $waktu[3]);
        $tutup = self::jam24($waktu[4], $waktu[5], $waktu[6] ?? '');

        if ($rentang !== []) {
            $potongan = preg_split('/\s*(?:-|to|sampai|s\/d|hingga)\s*/u', $rentang[0]) ?: [];
            $dari = $hari[trim($potongan[0] ?? '')] ?? null;
            $sampai = $hari[trim($potongan[1] ?? '')] ?? null;

            if ($dari === null || $sampai === null) {
                return [];
            }

            $semua = array_values(array_unique(array_values($hari)));
            $mulai = array_search($dari, $semua, true);
            $akhir = array_search($sampai, $semua, true);

            if ($mulai === false || $akhir === false) {
                return [];
            }

            $daftar = [];

            for ($i = $mulai; ; $i = ($i + 1) % 7) {
                $daftar[] = $semua[$i];

                if ($i === $akhir || count($daftar) > 7) {
                    break;
                }
            }
        } elseif ($satuHari !== []) {
            $daftar = [$hari[$satuHari[1]]];
        } else {
            return [];
        }

        return [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => $daftar,
            'opens' => $buka,
            'closes' => $tutup,
        ]];
    }

    private static function jam24(string $jam, string $menit, string $penanda): string
    {
        $angka = (int) $jam;
        $penanda = strtolower(trim($penanda));

        if ($penanda === 'pm' && $angka < 12) {
            $angka += 12;
        } elseif ($penanda === 'am' && $angka === 12) {
            $angka = 0;
        }

        return str_pad((string) $angka, 2, '0', STR_PAD_LEFT).':'.$menit;
    }

    /** Jalur navigasi (breadcrumb) untuk halaman produk. */
    public static function remah(Product $produk): array
    {
        $item = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => route('front.home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Products',
                'item' => route('front.products.index'),
            ],
        ];

        $kategori = $produk->category;

        if ($kategori !== null) {
            $item[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $kategori->nama(),
                'item' => route('front.products.index', ['kategori' => $kategori->slug]),
            ];
        }

        $item[] = [
            '@type' => 'ListItem',
            'position' => count($item) + 1,
            'name' => $produk->judul(),
            'item' => route('front.products.show', $produk->slug),
        ];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $item,
        ];
    }

    /** FAQPage: potongan tanya-jawab yang paling sering dikutip mesin jawaban. */
    public static function faq(array $tanyaJawab): array
    {
        $daftar = [];

        foreach ($tanyaJawab as $tanya => $jawab) {
            if (! is_string($tanya) || ! is_string($jawab) || trim($tanya) === '' || trim($jawab) === '') {
                continue;
            }

            $daftar[] = [
                '@type' => 'Question',
                'name' => $tanya,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $jawab,
                ],
            ];
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $daftar,
        ];
    }
}
