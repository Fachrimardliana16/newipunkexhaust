<?php

namespace App\Livewire\Front;

use App\Enums\MetodePembayaran;
use App\Enums\TipeKejadianKeamanan;
use App\Http\Middleware\ZonaPelanggan;
use App\Models\Courier;
use App\Models\Order;
use App\Services\Keranjang;
use App\Services\Keamanan\KlienRecaptcha;
use App\Services\Pembayaran\PaypalGateway;
use App\Services\PesananService;
use App\Support\CatatanAktivitas;
use App\Support\Internasional;
use App\Support\Keamanan;
use App\Support\PembatasLaju;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.front')]
class Checkout extends Component
{
    public const KUNCI_BATAS = 'checkout';

    #[Validate('required|string|min:2|max:80')]
    public string $nama = '';

    #[Validate('required|email|max:120')]
    public string $email = '';

    #[Validate('required|string|min:8|max:20')]
    public string $telepon = '';

    #[Validate('required|string|min:5|max:180')]
    public string $alamat1 = '';

    #[Validate('nullable|string|max:180')]
    public string $alamat2 = '';

    #[Validate('required|string|min:2|max:60')]
    public string $kota = '';

    // Provinsi dan kode pos wajib untuk Indonesia, tetapi tidak semua negara
    // memilikinya. Aturan bersyaratnya diperiksa di buatPesanan().
    #[Validate('nullable|string|max:60')]
    public string $provinsi = '';

    #[Validate('nullable|string|max:10')]
    public string $kodePos = '';

    #[Validate('required|string|max:40')]
    public string $kurir = '';

    /**
     * Negara tujuan, kode dua huruf (ISO 3166-1 alpha-2).
     *
     * Wajib per huruf latin yang seragam: alamat saja tidak cukup untuk
     * menghitung ongkir internasional — "Singapore", "S'pore" dan
     * "SG / Singapura" muncul dalam satu kolom, dan tidak ada yang mau
     * menebak mana yang mana.
     */
    // Tidak memakai #[Validate] untuk negara: daftar negara berasal dari
    // Internasional::negara(), dan ekspresi yang memanggil fungsi tidak boleh
    // ditulis dalam atribut. Aturannya ada di buatPesanan().
    public string $negara = 'ID';

    #[Validate('nullable|string|max:500')]
    public string $catatan = '';

    #[Validate('required|in:paypal,manual')]
    public string $metode = 'manual';

    /** Persetujuan syarat dan kebijakan privasi. */
    public bool $setujuSyarat = false;

    /** Token reCAPTCHA v2 dari widget checkout. */
    public string $recaptchaToken = '';

    /**
     * Jebakan bot. Kolom ini tersembunyi dan wajib kosong.
     *
     * Bot yang mengisi semua kolom formulir ikut mengisi ini; manusia yang
     * tidak melihatnya membiarkannya kosong. Dipisah dari validasi biasa
     * supaya galatnya tidak mengajarkan bot cara memperbaiki diri.
     */
    public string $situs = '';

    public ?string $galat = null;

    /**
     * Segel anti-penyalahgunaan: satu pesanan per halaman yang dimuat.
     *
     * Nilainya berupa string acak panjang yang digenerate saat mount() dan
     * hanya dilewatkan bersama permintaan buatPesanan(). Permintaan yang
     * membawa nilai salah, kosong, atau ulangan ditolak. Ini yang mencegah
     * satu sesi checkout mengirim RATUSAN pesanan beruntun, dan memaksa
     * pengunjung yang berpura-pura menjadi sesi baru untuk setiap percobaan.
     */
    public string $segel = '';

    public function mount(Keranjang $keranjang): void
    {
        if ($keranjang->jumlahItem() === 0) {
            $this->redirect(route('front.cart'), navigate: true);

            return;
        }

        $this->segel = bin2hex(random_bytes(24));

        // Waktu mulai dan segel disimpan di sesi, bukan properti publik
        // Livewire. Properti publik ikut dikirim ke peramban dan dapat diubah
        // klien, sehingga jebakan waktu formulir bisa dilewati hanya dengan
        // mengganti nilainya.
        session([
            'checkout.dimulai_pada' => now()->timestamp,
            'checkout.segel_hash' => hash('sha256', $this->segel),
        ]);

        // Catatan yang sudah ditulis di halaman keranjang diteruskan ke sini
        // (checklist F7-03), sehingga pembeli tidak perlu menulisnya dua kali.
        $this->catatan = $keranjang->catatan();

        // Kurir mengikuti master ekspedisi, bukan pilihan bawaan yang ditulis
        // di kode. Tanpa ini, mengubah daftar kurir menuntut perubahan kode.
        $this->kurir = (string) (Courier::bawaan()->name ?? '');

        // Metode pembayaran mengikuti mode yang aktif. Mode "manual" tidak boleh
        // menyodorkan PayPal, dan sebaliknya.
        $this->metode = match (Pengaturan::instance()->teks('payment_mode', 'manual')) {
            'paypal' => 'paypal',
            'both' => 'paypal',
            default => 'manual',
        };

        // Negara mengikuti alamat tersimpan, atau Indonesia. Mata uang mengikuti
        // negara: dalam negeri selalu IDR, luar negeri menawarkan USD sebagai
        // pilihan (tetap boleh memilih IDR).
        //
        // Pembeli yang kembali memakai zona yang dipilih sebelumnya lewat
        // cookie. Bila ia sudah pernah memilih Singapura, kolom negara sudah
        // terisi — dan ia tidak perlu mengulanginya setiap kali kembali.
        $zona = ZonaPelanggan::sekarang();

        $this->negara = $zona !== '' ? $zona : 'ID';

        if (auth()->check()) {
            $user = auth()->user();
            $this->nama = (string) $user->name;
            $this->email = (string) $user->email;
            $this->telepon = (string) ($user->phone_number ?? '');

            $utama = $user->addresses()->where('is_primary', true)->first()
                ?? $user->addresses()->first();

            if ($utama) {
                $this->nama = $utama->recipient_name;
                $this->telepon = $utama->phone_number;
                $this->alamat1 = $utama->address_line_1;
                $this->alamat2 = (string) $utama->address_line_2;
                $this->kota = $utama->city;
                $this->provinsi = $utama->state_province;
                $this->kodePos = $utama->postal_code;

                $kodeNegara = strtoupper(substr((string) ($utama->country ?? 'ID'), 0, 2));

                if ($kodeNegara !== '' && isset(Internasional::negara()[$kodeNegara])) {
                    $this->negara = $kodeNegara;
                }
            }
        }
    }

    /**
     * Ciri penyalahgunaan yang diuji, satu per satu. Spam checkout bukan
     * satu bentuk, dan penyaring yang hanya mengenali satu pola menyerahkan
     * sisanya ke admin untuk dibersihkan manual.
     */
    private const CIRI_PENYALAHGUNAAN = [
        // Alamat yang memuat beberapa tautan. Ini pola spam, bukan alamat
        // pengiriman. Aksara non-Latin TIDAK ditolak: pembeli Jepang, Tiongkok,
        // Arab, dan Rusia berhak menulis alamatnya dalam aksaranya sendiri.
        'tautan_terlalu_banyak' => 'The address does not need to contain links.',
        'nama_kelabu' => 'The recipient name does not look valid. Please type your name.',
        'telepon_patokan' => 'That phone number is not valid. Please check it.',
        'segel_ulang' => 'This form has already been used. Reload the checkout page.',
    ];

    /**
     * Periksa ciri penyalahgunaan. Mengembalikan pesan galat atau null.
     *
     * Semua pemeriksaan adalah heuristik: polanya yang menggoda, bukan yang
     * salah pasti. Karena itu kejahatannya TIDAK menghentikan pesanan bila
     * hanya satu ciri lemah (seperti campur aksara) — ia mengembalikan galat
     * karena alamat tak terbaca. Tetapi alat ini mengenali beberapa syarat
     * sekaligus sebelum harus memutuskan.
     */
    private function ciriPenyalahgunaan(): ?string
    {
        $alamat = $this->alamat1.' '.$this->alamat2;

        // a) Tautan beruntun di alamat.
        if (substr_count(strtolower($alamat), 'http') >= 2) {
            return self::CIRI_PENYALAHGUNAAN['tautan_terlalu_banyak'];
        }

        // b) Nama penerima dimulai dengan angka: "12345" dsb.
        if (preg_match('/^\d/u', trim($this->nama)) === 1) {
            return self::CIRI_PENYALAHGUNAAN['nama_kelabu'];
        }

        // c) Telepon berulang angka yang sama ("00000000000" dsb).
        if (preg_match('/^(.)\1{6,}$/', preg_replace('/\D/', '', $this->telepon) ?: '') === 1) {
            return self::CIRI_PENYALAHGUNAAN['telepon_patokan'];
        }

        return null;
    }

    public function buatPesanan(Keranjang $keranjang, PesananService $pesanan): void
    {
        $this->galat = null;

        // 1) Jebakan bot dan waktu minimum. Tanpa CAPTCHA, ini yang menyaring
        //    pengiriman otomatis. Waktu mulai diambil dari sesi agar tidak
        //    dapat dimanipulasi lewat properti Livewire di peramban.
        $mulaiPada = (int) session('checkout.dimulai_pada', 0);

        if ($this->situs !== ''
            || $mulaiPada <= 0
            || now()->timestamp - $mulaiPada < (int) config('iksan.brute_force.min_form_seconds')) {
            $this->galat = 'The form was submitted too quickly. Reload the page and try again.';

            return;
        }

        // Kunci berlapis: IP + sesi untuk kuota normal, dan IP saja sebagai
        // pagar atas. Menghapus cookie sesi tidak memberi kuota baru tanpa
        // batas, tetapi satu kantor di balik NAT tidak saling mengunci.
        $tunggu = PembatasLaju::terlaluCepat(
            self::KUNCI_BATAS,
            (int) config('iksan.rate_limits.checkout')[0],
        );

        if ($tunggu !== null) {
            abort(429, 'Too many checkout attempts. Try again in a few minutes.');
        }

        PembatasLaju::hit(
            self::KUNCI_BATAS,
            (int) config('iksan.rate_limits.checkout')[1],
        );

        // Segel. Satu muat halaman = satu pesanan.
        //
        // Nilai yang dibandingkan adalah hash yang disimpan mount() di sesi.
        // Segel yang dikirim klien hanya dicocokkan; klien tidak dapat membuat
        // hash baru karena hash tidak pernah dikirim ke peramban.
        //
        // Segel BELUM dihapus di sini. Menghapusnya sebelum validasi berarti
        // satu galat kolom membuat kiriman ulang berikutnya ditolak dan pembeli
        // harus memuat ulang halaman, kehilangan seluruh isian.
        $segelSah = session('checkout.segel_hash');

        if (! is_string($segelSah) || $this->segel === ''
            || ! hash_equals($segelSah, hash('sha256', $this->segel))) {
            $this->galat = 'The form must be reloaded before it can be used again.';

            return;
        }

        // Validasi atribut dulu: nama, email, telepon, alamat, dll.
        $this->validate();

        // Lalu negara, aturan terpisah. Daftar negara berasal dari
        // Internasional::negara(), dan ekspresi seperti itu tidak boleh ditulis
        // dalam atribut #[Validate].
        //
        // Sengaja TIDAK memakai validate([aturan]) dengan array yang hanya
        // memuat 'negara': itu membuang seluruh aturan atribut, sehingga
        // pesanan tanpa alamat yang sah bisa lolos. Dua langkah terpisah.
        Validator::make(
            ['negara' => $this->negara],
            ['negara' => ['required', 'string', 'size:2', Rule::in(array_keys(Internasional::negara()))]],
            [
                'negara.required' => 'Choose a destination country.',
                'negara.in' => 'That destination country is not recognised.',
            ],
        )->validate();

        // Provinsi dan kode pos adalah syarat pengiriman domestik. Pembeli
        // luar negeri sering tidak punya keduanya; memaksanya mengisi nilai
        // karangan hanya membuat label pengiriman salah.
        Validator::make(
            ['provinsi' => $this->provinsi, 'kodePos' => $this->kodePos],
            [
                'provinsi' => [Rule::requiredIf($this->negara === 'ID'), 'nullable', 'string', 'min:2', 'max:60'],
                'kodePos' => [Rule::requiredIf($this->negara === 'ID'), 'nullable', 'string', 'min:3', 'max:10'],
            ],
            [
                'provinsi.required' => 'Province is required for delivery within Indonesia.',
                'kodePos.required' => 'Postal code is required for delivery within Indonesia.',
            ],
        )->validate();

        // Persetujuan syarat dan kebijakan privasi.
        Validator::make(
            ['setuju' => $this->setujuSyarat],
            ['setuju' => ['accepted']],
            ['setuju.accepted' => 'Please agree to the Terms and Privacy Policy before placing the order.'],
        )->validate();

        // Kurir harus salah satu yang aktif. Atribut #[Validate] hanya
        // memeriksa panjang teks, sehingga nilai yang disisipkan lewat
        // permintaan langsung akan lolos dan tersimpan sebagai nama kurir
        // yang tidak pernah ada di daftar toko.
        Validator::make(
            ['kurir' => $this->kurir],
            ['kurir' => ['required', 'string', Rule::in(Courier::aktifNama())]],
            ['kurir.in' => 'That courier is not available.'],
        )->validate();

        // Metode pembayaran harus salah satu yang aktif di pengaturan. Atribut
        // #[Validate] hanya memeriksa paypal/manual, sehingga permintaan
        // langsung dapat memilih metode yang sedang dimatikan admin.
        $metodeSah = match (Pengaturan::instance()->teks('payment_mode', 'manual')) {
            'paypal' => ['paypal'],
            'both' => ['paypal', 'manual'],
            default => ['manual'],
        };

        if (! in_array($this->metode, $metodeSah, true)) {
            $this->galat = 'That payment method is not available right now. Reload the checkout page and try again.';

            return;
        }

        // Ciri penyalahgunaan. Dijalankan SETELAH validasi kolom dasar agar
        //    pesan salah kolom tidak berubah, dan SEBELUM pesanan dibuat —
        //    bukan sesudah.
        $ciri = $this->ciriPenyalahgunaan();

        if ($ciri !== null) {
            $this->galat = $ciri;

            // Dicatat supaya admin dapat melihat pola, bukan hanya galat
            // sesaat di layar pembeli.
            Keamanan::catat(
                TipeKejadianKeamanan::BatasLaju,
                request(),
                ringkasan: 'Checkout mencurigakan ('.$ciri.') negara '.$this->negara
                    .' — pesanan tidak dibuat.',
            );

            return;
        }

        // Verifikasi reCAPTCHA (bila Site Key & Secret Key terisi). Dilakukan
        // setelah validasi kolom supaya token tidak hangus karena salah ketik.
        $recaptcha = app(KlienRecaptcha::class);

        if ($recaptcha->aktif() && ! $recaptcha->verifikasi($this->recaptchaToken, request()->ip())) {
            $this->recaptchaToken = '';
            $this->galat = 'Please complete the reCAPTCHA verification and try again.';
            $this->dispatch('recaptcha-gagal');

            Keamanan::catat(
                TipeKejadianKeamanan::BatasLaju,
                request(),
                ringkasan: 'Checkout ditolak: verifikasi reCAPTCHA tidak sah.',
            );

            return;
        }

        // Pesanan dibuat sekali saja (checklist F7-07).
        //
        // Tanpa penanda ini, satu klik ganda atau satu percobaan ulang setelah
        // jaringan tersendat menghasilkan dua pesanan dan dua tahanan stok
        // untuk barang yang sama. Penandanya disimpan di sesi, jadi berlaku
        // per pengunjung; yang menjaganya dari penyerobotan adalah kunci
        // keranjang yang dipakai di sini.
        $kunciPesan = 'checkout:terkirim:'.session()->getId();

        if (session()->has($kunciPesan)) {
            $nomor = (string) session()->get($kunciPesan);

            $sudah = Order::query()->where('order_number', $nomor)->first();

            if ($sudah !== null) {
                $this->redirect(route('front.order.success', $sudah), navigate: true);

                return;
            }
        }

        try {
            $order = $pesanan->buatDariKeranjang(
                keranjang: $keranjang,
                data: [
                    'nama' => $this->nama,
                    'email' => $this->email,
                    'telepon' => $this->telepon,
                    'alamat1' => $this->alamat1,
                    'alamat2' => $this->alamat2,
                    'kota' => $this->kota,
                    'provinsi' => $this->provinsi,
                    'kodePos' => $this->kodePos,
                    'kurir' => $this->kurir,
                    'negara' => $this->negara,
                    'catatan' => $this->catatan,
                ],
                metode: MetodePembayaran::from($this->metode),
                user: auth()->user(),
            );
        } catch (QueryException $e) {
            // Galat basis data tidak pernah ditampilkan apa adanya: pesannya
            // memuat SQL dan nama kolom. Pembeli cukup diberi tahu bahwa
            // pesanan belum tersimpan; rinciannya masuk log.
            Log::error('Checkout gagal menyimpan pesanan.', ['galat' => $e->getMessage()]);
            $this->galat = 'We could not create your order. Please try again in a moment.';

            return;
        } catch (\RuntimeException $e) {
            $this->galat = $e->getMessage();

            return;
        }

        // Pesanan sudah tersimpan: segel ini tidak boleh dipakai lagi. Bila
        // PayPal kemudian gagal dihubungi, pesanan tetap ada dan pembeli
        // melanjutkan lewat tombol di halaman sukses — bukan dengan mengirim
        // formulir checkout sekali lagi (yang akan membuat pesanan kedua).
        session()->forget('checkout.segel_hash');

        /* ═══ PAYPAL: pembeli harus BENAR-BENAR pergi ke PayPal ═══════════
         *
         * Sebelumnya blok ini tidak ada sama sekali. Checkout hanya mencatat
         * `payment_method = paypal` lalu langsung melepas pembeli ke halaman
         * sukses — tanpa satu pun panggilan ke PayPal. Akibatnya pembeli
         * buntu: pesanan berstatus "belum dibayar", tidak ada tombol bayar,
         * dan tidak ada cara melanjutkan.
         *
         * Di sini pesanan PayPal dibuat, lalu pembeli diarahkan ke halaman
         * persetujuan milik PayPal. Uangnya belum berpindah pada titik ini;
         * penangkapan dana terjadi setelah pembeli menyetujui, di halaman
         * kembali (lihat PaypalKembali).
         *
         * KEGAGALAN TIDAK MEMBATALKAN PESANAN. Kalau PayPal sedang tidak
         * dapat dihubungi, pesanan tetap ada dan pembeli tetap mendapat
         * halaman sukses berisi tombol "Coba bayar lagi". Membuang pesanan
         * hanya karena pihak ketiga sedang down berarti pembeli kehilangan
         * pilihannya tanpa alasan.
         */
        if ($order->payment_method === MetodePembayaran::Paypal && ! $order->shipping_is_intl) {
            try {
                $hasil = app(PaypalGateway::class)->buatPesanan($order);

                if (filled($hasil['setuju_url'] ?? null)) {
                    CatatanAktivitas::catat('paypal.pesanan-dibuat', [
                        'pesanan' => $order->order_number,
                        'paypal_id' => $hasil['id'],
                    ]);

                    // Langsung ke PayPal: pembeli tidak perlu singgah di
                    // halaman sukses lalu mencari tombol tambahan.
                    $this->redirect($hasil['setuju_url']);

                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('PayPal gagal membuat pesanan', [
                    'pesanan' => $order->order_number,
                    'galat' => $e->getMessage(),
                ]);

                // Pesanan tetap ada; pembeli mendapat tombol coba lagi di
                // halaman sukses.
            }
        }

        session()->put($kunciPesan, $order->order_number);

        // Zona pengiriman diingat supaya kunjungan berikutnya tidak mengisi
        // ulang kolom negara. Ditulis hanya setelah pesanan berhasil dibuat:
        // pilihan yang gagal tersimpan akan membuat pembeli terjebak di zona
        // yang bukan ia pilih.
        //
        // Ini penulisan yang TIDAK butuh cookie izin terlebih dulu: pembeli
        // baru saja memilih negara sendiri di form ini, jadi persetujuannya
        // nyata dan tertulis pada tindakan itu — bukan sekedar izin di
        // pemberitahuan cookie. Cookie izin ikut ditulis supaya pemberitahuan
        // tidak muncul lagi setelahnya.
        cookie()->queue(cookie(
            name: ZonaPelanggan::COOKIE,
            value: $this->negara,
            minutes: 60 * 24 * 365,
            path: '/',
            secure: request()->isSecure(),
            httpOnly: false,
            sameSite: 'lax',
        ));

        cookie()->queue(cookie(
            name: ZonaPelanggan::IZIN,
            value: '1',
            minutes: 60 * 24 * 365,
            path: '/',
            secure: request()->isSecure(),
            httpOnly: false,
            sameSite: 'lax',
        ));

        $this->dispatch('keranjang-berubah');
        $this->redirect(route('front.order.success', $order), navigate: true);
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();
        $keranjang = app(Keranjang::class);

        $mode = $toko->teks('payment_mode', 'manual');

        // Daftar kurir dari tabel master (PRD Bagian 8 langkah 3 menyebut
        // daftar statis; "statis" berarti tidak dihitung dari berat atau
        // tujuan, bukan berarti tidak dapat diubah tanpa menyentuh kode).
        $kurir = Courier::aktifNama();

        if ($this->kurir !== '' && ! in_array($this->kurir, $kurir, true)) {
            $kurir[] = $this->kurir;
        }

        $danNegeri = Internasional::dalamNegeri($this->negara);

        $recaptcha = app(KlienRecaptcha::class);

        return view('livewire.front.checkout', [
            'recaptchaAktif' => $recaptcha->aktif(),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
            // Untuk luar negeri, ongkir belum sah sampai admin memasukkan
            // penawaran. Checkout tidak boleh menagih tarif domestik.
            'ringkasan' => $keranjang->ringkasan($danNegeri),
            'modePembayaran' => $mode,
            'daftarNegara' => Internasional::negara(),
            'danNegeri' => $danNegeri,
            'namaNegara' => Internasional::namaNegara($this->negara),
            'kodeTelepon' => Internasional::kodeTelepon($this->negara),
            // Hanya metode yang memang aktif. Menampilkan pilihan PayPal saat
            // mode manual berarti menawarkan pembayaran yang tidak tersedia.
            'daftarMetode' => match ($mode) {
                'paypal' => ['paypal'],
                'both' => ['paypal', 'manual'],
                default => ['manual'],
            },
            // Diberi nama berbeda dari properti $kurir. Livewire menyuntikkan
            // properti publik ke dalam view, dan nama yang sama membuat properti
            // (string) menimpa variabel ini (daftar), sehingga @foreach atasnya
            // gagal dan halaman checkout tidak dapat dirender sama sekali.
            'daftarKurir' => $kurir,
            // Ringkasan checkout tidak lagi mengirim perkiraan mata uang asing.
            // Pilihan mata uang dihapus dan seluruh situs kini menagih USD,
            // jadi satu-satunya angka yang perlu dibaca pembeli sudah ada di
            // $ringkasan — dalam dolar.
        ])
            ->title(__('site.checkout.title').' · '.$toko->teks('site_name'))
            ->layoutData([
                'kanonikal' => route('front.checkout'),
                'metaOg' => [
                    'tipe' => 'website',
                    'judul' => __('site.checkout.title'),
                    'deskripsi' => $toko->teks('site_description', __('site.brand.tagline')),
                    'gambar' => null,
                ],
                // Halaman checkout tidak boleh diindeks: isinya bergantung pada
                // keranjang pengunjung, dan yang terindeks hanya akan berupa
                // halaman kosong atau keranjang orang lain.
                'tanpaIndeks' => true,
            ]);
    }
}
