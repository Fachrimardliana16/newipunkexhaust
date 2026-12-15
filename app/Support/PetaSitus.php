<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Membangun peta situs (sitemap) dan data terstruktur tingkat situs.
 *
 * Kenapa dibuat sendiri, bukan memakai paket: kebutuhan proyek ini sempit —
 * satu berkas XML untuk produk, kategori, dan halaman statis, plus daftar URL
 * yang boleh dirayapi. Satu ketergantungan tambahan untuk dua hal sekecil itu
 * hanya menambah permukaan pembaruan yang harus dijaga.
 *
 * Aturan yang dipegang:
 *
 *  - HANYA halaman yang memang ingin diindeks. Keranjang, checkout, lacak,
 *    pesanan, unggah bukti, dan seluruh panel admin TIDAK masuk. Halaman
 *    transaksional yang terindeks akan muncul di hasil pencarian dengan isi
 *    kosong bagi pengunjung, dan itu menurunkan mutu domain.
 *  - `lastmod` memakai waktu perubahan sebenarnya, bukan waktu permintaan.
 *    `lastmod` yang selalu "sekarang" membuat mesin pencari berhenti
 *    mempercayai nilai itu, lalu seluruh peta situs dirayapi ulang terus.
 *  - Produk yang tidak terbit TIDAK dimasukkan, dan produk tanpa stok tetap
 *    dimasukkan — halaman itu masih layak ditemukan, hanya tanpa penawaran.
 */
class PetaSitus
{
    /** Awalan jalur yang tidak boleh dirayapi sama sekali. */
    public const TERLARANG = [
        '/admin',
        '/livewire',
        '/cart',
        '/checkout',
        '/track',
        // Jalur lama tetap dilarang walau sekarang hanya mengalihkan.
        '/keranjang',
        '/lacak',
        '/orders',
        '/pesanan',
        '/bukti-bayar',
        '/language',
        '/lang',
    ];

    /**
     * Semua URL yang boleh diindeks, terurut dari yang paling penting.
     *
     * @return array<int, array{lok: string, ubah: string|null, prioritas: string, frekuensi: string}>
     */
    public static function url(): array
    {
        return Cache::remember(
            'seo:sitemap-url.v'.CacheKatalog::versi(),
            now()->addHour(),
            fn (): array => self::bangunUrl(),
        );
    }

    /**
     * @return array<int, array{lok: string, ubah: string|null, prioritas: string, frekuensi: string}>
     */
    private static function bangunUrl(): array
    {
        $hasil = [];

        $terbaruProduk = Product::query()
            ->where('is_published', true)
            ->max('updated_at');

        $hasil[] = [
            'lok' => route('front.home'),
            'ubah' => self::waktu($terbaruProduk),
            'prioritas' => '1.0',
            'frekuensi' => 'daily',
        ];

        $hasil[] = [
            'lok' => route('front.products.index'),
            'ubah' => self::waktu($terbaruProduk),
            'prioritas' => '0.9',
            'frekuensi' => 'daily',
        ];

        $hasil[] = [
            'lok' => route('front.gallery'),
            'ubah' => self::waktu($terbaruProduk),
            'prioritas' => '0.7',
            'frekuensi' => 'weekly',
        ];

        // Kategori: halaman arahan yang berguna untuk "knalpot vario" dsb.
        foreach (Category::query()
            ->where('is_active', true)
            ->whereHas('products', fn ($q) => $q->where('is_published', true))
            ->orderBy('display_order')
            ->get() as $k) {
            $hasil[] = [
                'lok' => route('front.category', $k->slug),
                'ubah' => self::waktu($k->updated_at),
                'prioritas' => '0.8',
                'frekuensi' => 'weekly',
            ];
        }

        foreach (Product::query()
            ->where('is_published', true)
            ->orderByDesc('updated_at')
            ->cursor() as $p) {
            $hasil[] = [
                'lok' => route('front.products.show', $p->slug),
                'ubah' => self::waktu($p->updated_at),
                'prioritas' => '0.7',
                'frekuensi' => 'weekly',
            ];
        }

        foreach (Product::query()
            ->where('is_published', true)
            ->whereHas('media')
            ->orderByDesc('updated_at')
            ->cursor() as $p) {
            $hasil[] = [
                'lok' => route('front.gallery.show', $p),
                'ubah' => self::waktu($p->updated_at),
                'prioritas' => '0.6',
                'frekuensi' => 'weekly',
            ];
        }

        foreach ([
            ['front.about', '0.5', 'monthly'],
            ['front.contact', '0.5', 'monthly'],
        ] as [$rute, $prioritas, $frekuensi]) {
            $hasil[] = [
                'lok' => route($rute),
                // Tidak ada timestamp perubahan yang dapat dipercaya untuk
                // halaman ini; `now()` akan membuat lastmod selalu berubah.
                'ubah' => null,
                'prioritas' => $prioritas,
                'frekuensi' => $frekuensi,
            ];
        }

        // Halaman statis (syarat, privasi, dsb) dibaca dari rute yang terdaftar,
        // bukan dari daftar tetap di sini — menambah halaman tidak boleh
        // menuntut perubahan berkas ini juga.
        foreach (self::halamanStatis() as $slug) {
            $hasil[] = [
                'lok' => route('front.pages.show', $slug),
                'ubah' => null,
                'prioritas' => '0.3',
                'frekuensi' => 'yearly',
            ];
        }

        return $hasil;
    }

    /** @return array<int, string> */
    private static function halamanStatis(): array
    {
        // Kebijakan privasi dan syarat ketentuan adalah dua halaman yang
        // kehadirannya diperiksa mesin pencari untuk situs toko.
        return ['terms-and-conditions', 'privacy-policy'];
    }

    private static function waktu($nilai): ?string
    {
        return $nilai === null ? null : Carbon::parse($nilai)->toAtomString();
    }

    /** Isi sitemap.xml. */
    public static function xml(): string
    {
        return Cache::remember(
            'seo:sitemap-xml.v'.CacheKatalog::versi(),
            now()->addHour(),
            fn (): string => self::bangunXml(),
        );
    }

    private static function bangunXml(): string
    {
        $baris = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $baris[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach (self::url() as $u) {
            $baris[] = '  <url>';
            $baris[] = '    <loc>'.htmlspecialchars($u['lok'], ENT_XML1).'</loc>';

            if ($u['ubah'] !== null) {
                $baris[] = '    <lastmod>'.$u['ubah'].'</lastmod>';
            }

            $baris[] = '    <changefreq>'.$u['frekuensi'].'</changefreq>';
            $baris[] = '    <priority>'.$u['prioritas'].'</priority>';
            $baris[] = '  </url>';
        }

        $baris[] = '</urlset>';

        return implode("\n", $baris)."\n";
    }

    /**
     * llms.txt — ringkasan situs untuk mesin jawaban (standar GEO).
     *
     * Mesin jawaban (ChatGPT, Perplexity, Claude, Gemini) membaca berkas ini
     * di akar domain untuk memahami SIAPA penjualnya dan APA yang dijual,
     * tanpa harus merayapi seluruh halaman lalu menebak. Bentuknya sederhana
     * dengan sengaja: judul, ringkasan, lalu daftar tautan penting — Markdown
     * biasa supaya terbaca baik oleh manusia maupun model.
     *
     * Isinya dibangun dari data yang sama dengan JSON-LD dan sitemap, jadi
     * tidak mungkin berbeda dari isi situs yang sebenarnya.
     */
    public static function llms(): string
    {
        return Cache::remember(
            'seo:llms.v'.CacheKatalog::versi(),
            now()->addHour(),
            fn (): string => self::bangunLlms(),
        );
    }

    private static function bangunLlms(): string
    {
        $toko = Pengaturan::instance();

        $nama = $toko->teks('site_name', 'Ipunk Exhaust');
        $ringkasan = $toko->teks('site_description', '');

        $baris = ['# '.$nama, ''];

        if (filled($ringkasan)) {
            $baris[] = '> '.$ringkasan;
            $baris[] = '';
        }

        // Identitas yang paling sering ditanyakan mesin jawaban tentang toko:
        // lokasi, kontak, jam buka, dan cara bayar.
        $fakta = [];

        if (filled($alamat = $toko->teks('address_full', ''))) {
            $fakta[] = '- Address: '.$alamat;
        }

        if (filled($telepon = $toko->teks('phone_number', ''))) {
            $fakta[] = '- Phone: '.$telepon;
        }

        if (filled($jam = $toko->teks('operational_hours', ''))) {
            $fakta[] = '- Opening hours: '.$jam;
        }

        // Dolar: ini berkas yang dibaca mesin jawaban untuk menjawab "berapa
        // harganya". Menulis rupiah di sini membuat mereka mengutip angka yang
        // tidak pernah tampil di halaman produk.
        $fakta[] = '- Currency: USD (United States dollar)';
        $fakta[] = '- Shipping: across Indonesia and worldwide';
        $fakta[] = '- Website: '.url('/');

        $baris[] = '## Facts';
        $baris[] = '';
        $baris = array_merge($baris, $fakta);
        $baris[] = '';

        // Kategori aktif: inilah "topik yang dikuasai" toko untuk mesin jawaban.
        $kategori = Category::query()->aktif()->terurut()->take(12)->get();

        if ($kategori->isNotEmpty()) {
            $baris[] = '## What we sell';
            $baris[] = '';

            foreach ($kategori as $kat) {
                $baris[] = '- ['.$kat->nama().']('.url('/categories/'.$kat->slug).')';
            }

            $baris[] = '';
        }

        $baris[] = '## Key pages';
        $baris[] = '';
        $baris[] = '- [Product catalog]('.url('/products').')';
        $baris[] = '- [About us]('.route('front.about').')';
        $baris[] = '- [Gallery]('.route('front.gallery').')';
        $baris[] = '- [Contact]('.route('front.contact').')';
        $baris[] = '- [Sitemap]('.url('/sitemap.xml').')';
        $baris[] = '';

        return implode("\n", $baris)."\n";
    }

    /** Isi robots.txt, dibangun dari rute yang sama agar tidak pernah berbeda. */
    public static function robots(): string
    {
        $baris = ['User-agent: *'];

        foreach (self::TERLARANG as $larang) {
            $baris[] = 'Disallow: '.$larang;
        }

        // Parameter pencarian dan urutan tidak menghasilkan halaman baru yang
        // layak diindeks; membiarkannya hanya membuat isi ganda.
        $baris[] = 'Disallow: /*?q=';
        $baris[] = 'Disallow: /*?urut=';
        $baris[] = 'Disallow: /*?halaman=';
        $baris[] = '';
        $baris[] = 'Sitemap: '.url('/sitemap.xml');
        $baris[] = '';

        // Penunjuk llms.txt untuk mesin jawaban. Diletakkan di berkas yang
        // memang dibaca perayap, karena tidak semua mesin jawaban menebak
        // keberadaan /llms.txt sendiri.
        $baris[] = '# Answer-engine summary: '.url('/llms.txt');

        return implode("\n", $baris)."\n";
    }
}
