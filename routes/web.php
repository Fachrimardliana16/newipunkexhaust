<?php

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\LogoEmail;
use App\Http\Controllers\WebhookPaypal;
use App\Http\Middleware\BlokirIp;
use App\Http\Middleware\SetLocale;
use App\Livewire\Front\About;
use App\Livewire\Front\Beranda;
use App\Livewire\Front\CartPage;
use App\Livewire\Front\Checkout;
use App\Livewire\Front\Contact;
use App\Livewire\Front\DetailProduk;
use App\Livewire\Front\Galeri;
use App\Livewire\Front\GaleriDetail;
use App\Livewire\Front\HalamanStatis;
use App\Livewire\Front\Kategori;
use App\Livewire\Front\PaypalKembali;
use App\Livewire\Front\PesananSukses;
use App\Livewire\Front\ProdukDaftar;
use App\Livewire\Front\ProdukDisukai;
use App\Livewire\Front\TrackOrder;
use App\Livewire\Front\UnggahBukti;
use App\Models\Order;
use App\Services\Pembayaran\PaypalGateway;
use App\Support\PetaSitus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
| Rute sisi depan. Seluruhnya publik. Keranjang berbasis sesi, jadi pembelian
| tidak menuntut pendaftaran akun.
|
| Penggantian bahasa lewat /lang/{locale} yang menulis cookie, bukan lewat
| parameter pada setiap rute, supaya URL tetap bersih.
*/

Route::middleware([SetLocale::class, BlokirIp::class])->group(function (): void {
    Route::get('/', Beranda::class)->name('front.home');

    // Logo transparan PNG untuk email (panel menyimpan logo sebagai WebP).
    Route::get('/email-logo.png', LogoEmail::class)->name('front.email-logo');

    Route::get('/products', ProdukDaftar::class)
        ->middleware('laju:search,q')
        ->name('front.products.index');

    // Galeri adalah halaman tersendiri, terpisah dari katalog produk.
    Route::get('/gallery', Galeri::class)->name('front.gallery');
    Route::get('/gallery/{galeri:slug}', GaleriDetail::class)->name('front.gallery.show');

    /* Daftar produk yang disukai pengunjung ini.
     *
     * Didaftarkan SESUDAH /products dan SEBELUM /products/{product:slug}.
     * Rute parameter cocok lebih dulu, jadi tanpa urutan ini "liked" akan
     * dicari sebagai slug produk dan halaman ini tidak pernah tercapai.
     *
     * Nama rutenya sengaja TIDAK memakai awalan front.products.*: pola itu
     * dipakai navigasi untuk menandai menu "Products" aktif, dan halaman ini
     * bukan bagian dari katalog publik. */
    Route::get('/products/liked', ProdukDisukai::class)->name('front.liked');

    Route::get('/products/{product:slug}', DetailProduk::class)->name('front.products.show');

    /*
    | Halaman kategori.
    |
    | Didaftarkan SESUDAH /produk/{product:slug} agar tidak tertukar: keduanya
    | memakai satu segmen, dan urutan pendaftaran menentukan siapa yang menang.
    | Awalan /kategori/ dipakai supaya tidak ada kemungkinan bentrok sama sekali.
    */
    Route::get('/categories/{slug}', Kategori::class)->name('front.category');

    /*
    | Halaman unggah bukti transfer.
    |
    | Dibuka tanpa akun karena checkout toko ini tidak mewajibkan akun. Yang
    | menjaga aksesnya adalah ULID pesanan: 26 karakter acak yang tidak dapat
    | ditebak, dan hanya diketahui pembeli dari halaman sukses pesanannya.
    */
    Route::get('/orders/{ulid}/pay', UnggahBukti::class)
        ->middleware('laju:payment_proof')
        ->name('front.payment.upload');

    Route::get('/about', About::class)->name('front.about');

    Route::get('/contact', Contact::class)->name('front.contact');

    Route::get('/cart', CartPage::class)->name('front.cart');
    Route::get('/checkout', Checkout::class)->name('front.checkout');

    // Tautan lama dipertahankan sebagai pengalihan permanen. Buku markah,
    // hasil pencarian, dan tautan dari pesan WhatsApp lama tidak boleh menjadi
    // 404 hanya karena nama halaman dipindahkan ke bahasa Inggris.
    Route::permanentRedirect('/tentang', '/about');
    Route::permanentRedirect('/kontak', '/contact');
    Route::permanentRedirect('/keranjang', '/cart');
    Route::permanentRedirect('/lacak', '/track');
    Route::permanentRedirect('/produk', '/products');
    Route::permanentRedirect('/produk/{slug}', '/products/{slug}');
    Route::permanentRedirect('/kategori/{slug}', '/categories/{slug}');
    Route::permanentRedirect('/galeri', '/gallery');
    Route::permanentRedirect('/pesanan/sukses/{order}', '/orders/success/{order}');
    Route::permanentRedirect('/pesanan/{ulid}/bayar', '/orders/{ulid}/pay');
    Route::permanentRedirect('/pesanan/{ulid}/paypal/kembali', '/orders/{ulid}/paypal/return');
    Route::permanentRedirect('/pesanan/{ulid}/paypal/mulai', '/orders/{ulid}/paypal/start');
    Route::permanentRedirect('/halaman/kebijakan-privasi', '/pages/privacy-policy');
    Route::permanentRedirect('/halaman/syarat-ketentuan', '/pages/terms-and-conditions');
    Route::permanentRedirect('/halaman/{slug}', '/pages/{slug}');
    Route::permanentRedirect('/lang/{locale}', '/language/{locale}');

    Route::get('/orders/success/{order:ulid}', PesananSukses::class)->name('front.order.success');

    /* Kembali dari PayPal.
     *
     * PayPal mengirim pembeli ke sini dengan `?token=<id-pesanan-paypal>`.
     * Halaman ini menangkap dananya, lalu menampilkan hasilnya. Rute terpisah
     * dari halaman sukses supaya pembeli yang membayar lewat PayPal tidak
     * mendarat di halaman yang berbicara tentang transfer bank manual. */
    Route::get('/orders/{ulid}/paypal/return', PaypalKembali::class)
        ->middleware('laju:paypal_return')
        ->name('front.paypal.return');

    /* Memulai ulang pembayaran PayPal untuk pesanan yang sudah ada.
     *
     * Dipakai tombol "Coba bayar lagi". Yang dibuat ulang hanya pesanan
     * PayPal-nya, BUKAN pesanan toko — membuat pesanan toko baru akan
     * menahan stok dua kali untuk satu pembelian.
     */
    Route::get('/orders/{ulid}/paypal/start', function (string $ulid) {
        $pesanan = Order::query()
            ->where('ulid', $ulid)
            ->where('payment_method', MetodePembayaran::Paypal)
            ->firstOrFail();

        if ($pesanan->payment_status === StatusPembayaran::Paid) {
            return redirect()->route('front.order.success', $pesanan);
        }

        // Pesanan batal sudah melepas stoknya. Membuat pesanan PayPal baru di
        // sini hanya akan menghasilkan pembayaran untuk barang yang tidak akan
        // dikirim.
        if ($pesanan->status !== StatusPesanan::Pending) {
            return redirect()
                ->route('front.order.success', $pesanan)
                ->with('galat', 'This order is no longer awaiting payment.');
        }

        // Ongkir internasional harus dikutip sebelum pembayaran dimulai.
        // Tanpa penjagaan ini, pembeli dapat membayar total tanpa ongkir.
        if ($pesanan->shipping_is_intl && $pesanan->shipping_quoted_at === null) {
            return redirect()
                ->route('front.order.success', $pesanan)
                ->with('galat', 'Wait for the international shipping quote before paying.');
        }

        try {
            $hasil = app(PaypalGateway::class)->buatPesanan($pesanan);

            if (filled($hasil['setuju_url'] ?? null)) {
                return redirect()->away($hasil['setuju_url']);
            }
        } catch (Throwable $e) {
            Log::warning('PayPal gagal memulai ulang', [
                'pesanan' => $pesanan->order_number,
                'galat' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('front.paypal.return', ['ulid' => $pesanan->ulid, 'gagal' => 1])
            ->with('galat', 'PayPal belum dapat dihubungi. Coba beberapa saat lagi.');
    })->middleware('laju:paypal_start')->name('front.paypal.start');
    Route::get('/track', TrackOrder::class)->middleware('laju:track_order')->name('front.track');

    Route::get('/pages/{slug}', HalamanStatis::class)->name('front.pages.show');

    /* Webhook PayPal.
     *
     * Didaftarkan DI LUAR grup middleware SetLocale + BlokirIp, dan itu
     * disengaja:
     *
     *   - SetLocale menulis cookie bahasa pada respons. Webhook bukan
     *     kunjungan peramban; cookie yang ditulis di sini tidak berguna.
     *   - BlokirIp menolak alamat yang sedang diblokir. Kalau suatu hari IP
     *     PayPal ikut terblokir, seluruh pemberitahuan pembayaran berhenti
     *     dan pesanan yang sudah dibayar tidak pernah lunas. Webhook
     *     mengamankan dirinya sendiri lewat verifikasi tanda tangan.
     *
     * CSRF dikecualikan di bootstrap/app.php: PayPal tidak mengirim token,
     * dan tanda tangan kriptografis sudah menjadi pengamannya. */
    Route::post('/paypal/webhook', WebhookPaypal::class)
        ->middleware('laju:webhook_paypal')
        ->name('front.paypal.webhook');

    /*
     * Pengganti bahasa DIMATIKAN.
     *
     * Situs ini berbahasa Inggris tunggal: APP_LOCALE=en dan middleware
     * SetLocale tidak lagi membaca cookie. Rute ini dulu menulis cookie
     * `iksan_locale` yang membuat peramban bertahan pada versi Indonesia
     * meski konfigurasi sudah diubah — sumber kebingungan saat rebranding.
     *
     * Dipertahankan sebagai rute yang mengarah ke beranda (bukan 404) supaya
     * tautan lama atau bookmark /lang/id tidak berakhir di halaman galat.
     */
    Route::get('/language/{locale}', function (): RedirectResponse {
        return redirect()->route('front.home');
    })->name('front.language');

    /*
    | SEO/GEO: peta situs dan robots.txt dilayani dari rute, bukan berkas statis.
    |
    | Alasannya bukan selera: daftar produk berubah setiap hari, dan robots.txt
    | yang berupa berkas statis akan berbeda dari sitemap.xml begitu ada produk
    | baru. Keduanya dibangun dari SATU sumber (App\Support\PetaSitus), jadi
    | mustahil keduanya saling bertentangan.
    |
    | Diletakkan di dalam grup yang sama supaya pemblokiran IP tetap berlaku.
    */
    Route::get('/sitemap.xml', function (): Response {
        return response(PetaSitus::xml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    })->name('front.sitemap');

    Route::get('/robots.txt', function (): Response {
        return response(PetaSitus::robots(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    })->name('front.robots');

    /* llms.txt — ringkasan situs untuk mesin jawaban (standar GEO).
       Didaftarkan sebagai rute, bukan berkas statis di public/, karena isinya
       mengikuti pengaturan toko dan kategori yang sedang aktif. Berkas statis
       akan basi setiap kali pemilik toko mengubah deskripsi atau menambah
       kategori. */
    Route::get('/llms.txt', function (): Response {
        return response(PetaSitus::llms(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    })->name('front.llms');
});
