<?php

namespace App\Livewire\Admin;

use App\Enums\GrupPengaturan;
use App\Enums\TipeKejadianKeamanan;
use App\Mail\EmailUji;
use App\Models\ProductMedia;
use App\Models\Setting;
use App\Models\User;
use App\Services\Gambar\PengecilGambar;
use App\Services\Pembayaran\KlienPaypal;
use App\Services\Pengaturan\PenulisPengaturan;
use App\Support\Keamanan;
use App\Support\KomponenPengaturan;
use App\Support\LogSurel;
use App\Support\TemplateEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Web Setting lima tab (checklist F4-01..F4-08).
 *
 * Satu komponen menangani kelima tab supaya perpindahan tab tidak memuat ulang
 * halaman dan nilai yang belum disimpan tidak hilang saat admin berpindah.
 * Penyimpanan tetap per tab: mengubah nomor WhatsApp tidak ikut menulis ulang
 * kredensial PayPal.
 */
#[Layout('layouts.admin')]
class PengaturanSitus extends KomponenAdmin
{
    use WithFileUploads;

    /** Tab aktif. Disimpan di URL supaya dapat ditautkan langsung. */
    #[Url(as: 'tab', history: true)]
    public string $tab = 'identity';

    /** Nilai formulir tab aktif, termasuk yang belum disimpan. */
    public array $nilai = [];

    /**
     * Berkas gambar yang baru dipilih, satu per kunci pengaturan. Livewire
     * mengunggahnya ke penyimpanan sementara, bukan langsung ke disk publik,
     * sehingga berkas belum tayang sebelum admin menekan simpan.
     *
     * @var array<string, mixed>
     */
    public array $berkas = [];

    public ?string $pesanSukses = null;

    public ?string $galat = null;

    /** @var array<string, mixed>|null hasil uji koneksi PayPal */
    public ?array $hasilPaypal = null;

    public bool $sedangUji = false;

    /** Nomor versi data, dipakai untuk memuat ulang formulir setelah simpan. */
    public int $versi = 0;

    /**
     * Baris rekening transfer manual, disunting sebagai daftar terstruktur
     * alih-alih JSON mentah. Disimpan ke `manual_bank_accounts` sebagai JSON
     * [{bank, nomor, atas_nama}] saat Simpan ditekan.
     *
     * @var array<int, array{bank: string, number: string, holder: string}>
     */
    public array $bankRows = [];

    public function mount(?string $tab = null): void
    {

        if ($tab !== null && $this->tabSah($tab)) {
            $this->tab = $tab;
        }

        if (! $this->tabSah($this->tab)) {
            $this->tab = GrupPengaturan::Identitas->value;
        }

        $this->muat();
    }

    /** Pindah tab tanpa memuat ulang halaman. */
    public function pilihTab(string $tab): void
    {
        if (! $this->tabSah($tab)) {
            return;
        }

        $this->tab = $tab;
        $this->bersihkanPesan();
        $this->muat();
    }

    public function simpan(PenulisPengaturan $penulis): void
    {
        // Diperiksa di server, bukan hanya dengan menyembunyikan tombol.
        // Permintaan Livewire dapat dikirim langsung tanpa melewati antarmuka,
        // sehingga menyembunyikan tombolnya saja tidak menghalangi apa pun.
        $this->authorize('aturSitus', User::class);

        $this->bersihkanPesan();

        if ($this->tab === GrupPengaturan::Pembayaran->value) {
            $this->siapkanRekening();
        }

        $aturan = $this->aturanBerprefiks();

        // Grup tanpa satu pun baris pengaturan menghasilkan larik aturan kosong.
        // Livewire melempar MissingRulesException untuk itu — 500 pada
        // /livewire/update, lalu komponen hilang dari DOM. Tidak ada yang perlu
        // divalidasi bila tidak ada kolom yang bisa diisi.
        if ($aturan !== []) {
            $this->validate(
                $aturan,
                [],
                $this->labelBerprefiks(),
            );
        }

        $this->unggahGambarTertunda($penulis);

        $nilai = KomponenPengaturan::saringKosong($this->nilai);

        if ($nilai === []) {
            $this->pesanSukses = __('site.msg.pengaturan.tidak_ada_perubahan');

            return;
        }

        try {
            $hasil = $penulis->simpan($nilai);
        } catch (Throwable $e) {
            Keamanan::catat(
                TipeKejadianKeamanan::AksesTidakSah,
                request(),
                auth()->user()?->email,
                auth()->id(),
                'Failed to save settings for tab '.$this->tab,
            );
            Log::error(__('site.msg.pengaturan.gagal'), [
                'tab' => $this->tab,
                'sebab' => $e->getMessage(),
            ]);

            $this->galat = __('site.msg.pengaturan.gagal_periksa');

            return;
        }

        $this->versi++;

        if ($hasil['diubah'] === []) {
            $this->pesanSukses = __('site.msg.pengaturan.tidak_ada_perubahan');
        } else {
            $this->pesanSukses = count($hasil['diubah']).' settings saved: '.implode(', ', $hasil['diubah']).'.';
        }

        // Muat ulang dari basis data supaya yang tampil benar-benar nilai
        // tersimpan, bukan sisa formulir.
        $this->muat();

        if ($this->tab === GrupPengaturan::Pembayaran->value) {
            // Hasil uji koneksi sebelumnya tidak lagi mewakili kredensial baru.
            $this->hasilPaypal = null;
        }
    }

    /**
     * Uji koneksi PayPal memakai kredensial TERSIMPAN, bukan yang sedang
     * diketik. Kalau admin baru mengubah kredensial dan belum menyimpan, yang
     * diuji masih yang lama — itu memang yang akan dipakai toko.
     */
    public function ujiKoneksiPaypal(KlienPaypal $klien): void
    {
        $this->authorize('aturSitus', User::class);

        $this->bersihkanPesan();
        $this->sedangUji = true;

        try {
            $this->hasilPaypal = $klien->ujiKoneksi();
        } catch (Throwable $e) {
            // Rincian teknis hanya ke log. Pesan pengecualian dapat memuat
            // kredensial PayPal, jalur berkas, atau jawaban mentah API.
            Log::error('Uji koneksi PayPal gagal', ['sebab' => $e->getMessage()]);

            $this->hasilPaypal = [
                'ok' => false,
                'pesan' => __('site.msg.pengaturan.paypal_gagal', ['pesan' => __('site.msg.pengaturan.cek_log')]),
                'detail' => [],
            ];
        } finally {
            $this->sedangUji = false;
        }
    }

    /**
     * Mengirim email percobaan ke alamat admin.
     *
     * Ada karena konfigurasi SMTP yang salah TIDAK terlihat sampai ada
     * pesanan sungguhan — dan saat itu terjadi, pembeli yang menunggu
     * emailnya tidak pernah tahu apa yang gagal. Tombol ini memindahkan
     * pemeriksaan itu ke saat pemilik toko masih di depan layar.
     *
     * Galat SMTP ditampilkan apa adanya (dipangkas). Pesan seperti
     * "Connection refused" atau "535 Authentication failed" langsung
     * menunjuk bagian mana yang salah; pesan ramah yang samar justru
     * membuat orang menebak-nebak.
     */
    public function ujiSmtp(): void
    {
        $this->authorize('aturSitus', User::class);

        $this->bersihkanPesan();

        $tujuan = trim((string) ($this->nilai['admin_email'] ?? ''));

        if ($tujuan === '' || filter_var($tujuan, FILTER_VALIDATE_EMAIL) === false) {
            $this->galat = __('site.msg.pengaturan.isi_email_dulu');

            return;
        }

        // Pengaturan yang baru diketik belum tersimpan; terapkan dulu supaya
        // yang diuji adalah isian di layar, bukan nilai lama di basis data.
        $this->terapkanKonfigurasiSementara();

        $mailable = new EmailUji($tujuan);
        $log = LogSurel::mulai(
            'smtp-uji:'.(string) Str::uuid(),
            'email_uji',
            $tujuan,
            $mailable->envelope()->subject,
        );

        try {
            Mail::to($tujuan)->send($mailable);
            LogSurel::terkirim($log);

            $this->pesanSukses = 'Test email sent to '.$tujuan.'. Check the inbox (and spam folder) in a few minutes.';
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);
            Log::error('Test email failed', ['sebab' => $e->getMessage()]);
            $rinci = trim((string) preg_replace('/\s+/', ' ', $e->getMessage()));
            $rinci = mb_substr($rinci, 0, 300);
            $this->galat = __('site.msg.pengaturan.email_uji_gagal')
                .($rinci !== '' ? ' ('.$rinci.')' : '');
        }
    }

    /**
     * Menerapkan isian di layar ke config mail, tanpa menyimpan.
     *
     * Dipakai oleh ujiSmtp() supaya pengguna dapat mencoba sebelum menekan
     * Simpan. Nilai yang kosong diabaikan agar tidak menghapus konfigurasi
     * yang sudah benar.
     */
    private function terapkanKonfigurasiSementara(): void
    {
        $peta = [
            'mail_mailer' => 'mail.default',
            'mail_host' => 'mail.mailers.smtp.host',
            'mail_username' => 'mail.mailers.smtp.username',
            'mail_password' => 'mail.mailers.smtp.password',
            'mail_from_address' => 'mail.from.address',
            'mail_from_name' => 'mail.from.name',
        ];

        foreach ($peta as $kunci => $jalur) {
            $nilai = trim((string) ($this->nilai[$kunci] ?? ''));

            // Kolom password rahasia tidak pernah dikirim ke peramban sehingga
            // kosong saat admin tidak menggantinya. Pakai yang tersimpan.
            if ($kunci === 'mail_password' && $nilai === '') {
                $nilai = trim((string) (KomponenPengaturan::mentah('mail_password') ?? ''));
            }

            if ($nilai !== '') {
                config([$jalur => $nilai]);
            }
        }

        $port = trim((string) ($this->nilai['mail_port'] ?? ''));
        if ($port !== '' && ctype_digit($port)) {
            config(['mail.mailers.smtp.port' => (int) $port]);
        }

        $enkripsi = trim((string) ($this->nilai['mail_encryption'] ?? ''));
        if ($enkripsi !== '') {
            config(['mail.mailers.smtp.encryption' => $enkripsi === 'none' ? null : $enkripsi]);
        }

        // MailManager di-cache container; buang supaya memakai setelan baru.
        app()->forgetInstance('mail.manager');
        app()->forgetInstance('mailer');
    }

    /** Hapus kredensial tersimpan. Nilainya tidak pernah ditampilkan lagi. */
    public function hapusKredensial(string $kunci): void
    {
        $this->wajibKonfirmasiHapus();
        $this->authorize('aturSitus', User::class);

        $this->bersihkanPesan();

        if (! in_array($kunci, KomponenPengaturan::KUNCI_RAHASIA, true)) {
            $this->galat = 'Key "'.$kunci.'" is not a credential that can be deleted.';

            return;
        }

        KomponenPengaturan::hapus($kunci);

        $this->nilai[$kunci] = '';
        $this->nilai[KomponenPengaturan::kunciTerisi($kunci)] = false;
        $this->hasilPaypal = null;

        $this->pesanSukses = 'Credential "'.$kunci.'" removed. This setting is now empty.';
    }

    /**
     * Simpan berkas gambar yang dipilih sebelum nilai teks disimpan, supaya
     * kunci gambar sudah berisi jalur yang sah ketika divalidasi.
     */
    private function unggahGambarTertunda(PenulisPengaturan $penulis): void
    {
        if ($this->berkas === []) {
            return;
        }

        $pengecil = app(PengecilGambar::class);

        foreach ($this->berkas as $kunci => $unggahan) {
            if ($unggahan === null) {
                continue;
            }

            $this->validate([
                'berkas.'.$kunci => ['file', 'image', 'mimes:jpeg,png,webp,avif', 'max:5120'],
            ], [], [$kunci => 'Berkas '.$kunci]);

            $jalur = $penulis->simpanGambar($kunci, $unggahan, $pengecil);

            if ($kunci === 'site_favicon') {
                // <link rel="icon"> berada di <head>, di luar DOM komponen
                // Livewire. Tanpa event ini, ikon tab baru terlihat setelah
                // halaman dimuat ulang — padahal berkasnya sudah tersimpan.
                $url = ProductMedia::urlMedia($jalur);

                if ($url !== null) {
                    $this->dispatch('favicon-berubah', url: $url.'?v='.now()->timestamp);
                }
            }

            $this->nilai[$kunci] = $jalur;
            $this->berkas[$kunci] = null;
        }
    }

    /** Isi ulang nilai formulir untuk tab aktif. */
    private function muat(): void
    {
        // Instalasi baru belum punya baris `settings`, dan formulir dibangun
        // dari baris itu. Tanpa langkah ini halaman tampil dengan tab kosong:
        // tidak ada satu pun kolom yang dapat diisi.
        KomponenPengaturan::pastikanSkema($this->tab);

        $this->nilai = KomponenPengaturan::formulir($this->tab);
        $this->berkas = [];

        // Template email kosong berarti memakai teks bawaan. Tampilkan teks
        // bawaan itu di formulir supaya admin melihat isi yang benar-benar
        // dikirim dan cukup menyuntingnya, bukan menulis dari nol.
        if ($this->tab === GrupPengaturan::TemplateEmail->value) {
            foreach (TemplateEmail::semuaBawaan() as $kunci => $bawaan) {
                if (! filled($this->nilai[$kunci] ?? null)) {
                    $this->nilai[$kunci] = $bawaan;
                }
            }
        }

        if ($this->tab === GrupPengaturan::Pembayaran->value) {
            $this->muatRekening();
        }
    }

    private function muatRekening(): void
    {
        $mentah = KomponenPengaturan::mentah('manual_bank_accounts');
        $data = json_decode((string) $mentah, true);

        $this->bankRows = [];

        if (is_array($data)) {
            foreach ($data as $satu) {
                if (! is_array($satu)) {
                    continue;
                }

                $bank = trim((string) ($satu['bank'] ?? ''));
                $nomor = trim((string) ($satu['nomor'] ?? $satu['number'] ?? ''));
                $nama = trim((string) ($satu['atas_nama'] ?? $satu['holder'] ?? ''));

                if ($bank === '' && $nomor === '' && $nama === '') {
                    continue;
                }

                $this->bankRows[] = ['bank' => $bank, 'number' => $nomor, 'holder' => $nama];
            }
        }

        if ($this->bankRows === []) {
            $this->bankRows[] = ['bank' => '', 'number' => '', 'holder' => ''];
        }
    }

    public function tambahRekening(): void
    {
        $this->bankRows[] = ['bank' => '', 'number' => '', 'holder' => ''];
    }

    public function hapusRekening(int $index): void
    {
        unset($this->bankRows[$index]);
        $this->bankRows = array_values($this->bankRows);

        if ($this->bankRows === []) {
            $this->bankRows[] = ['bank' => '', 'number' => '', 'holder' => ''];
        }
    }

    /** Ubah baris rekening menjadi JSON pengaturan dan validasi isian parsial. */
    private function siapkanRekening(): void
    {
        $bersih = [];
        $galat = null;

        foreach ($this->bankRows as $i => $baris) {
            $bank = trim((string) ($baris['bank'] ?? ''));
            $nomor = trim((string) ($baris['number'] ?? ''));
            $nama = trim((string) ($baris['holder'] ?? ''));

            if ($bank === '' && $nomor === '' && $nama === '') {
                continue;
            }

            if ($bank === '' || $nomor === '') {
                $galat ??= 'Rekening baris '.($i + 1).': Bank dan nomor rekening wajib diisi (atau kosongkan seluruh baris).';

                continue;
            }

            $bersih[] = ['bank' => $bank, 'nomor' => $nomor, 'atas_nama' => $nama];
        }

        if ($galat !== null) {
            $this->addError('bankRows', $galat);

            throw \Illuminate\Validation\ValidationException::withMessages(['bankRows' => $galat]);
        }

        $this->nilai['manual_bank_accounts'] = json_encode($bersih, JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    /**
     * Livewire menuntut setiap kunci aturan menunjuk properti yang benar-benar
     * ada. Karena nilainya berada di dalam properti array $nilai, kuncinya harus
     * berawalan "nilai." — tanpa awalan itu, Livewire menolak sebelum validasi
     * dijalankan dengan galat "No property found for validation".
     *
     * @return array<string, array<int, mixed>>
     */
    private function aturanBerprefiks(): array
    {
        $aturan = [];

        foreach (KomponenPengaturan::aturan($this->tab) as $kunci => $daftar) {
            $aturan['nilai.'.$kunci] = $daftar;
        }

        return $aturan;
    }

    /** @return array<string, string> */
    private function labelBerprefiks(): array
    {
        $label = [];

        foreach (KomponenPengaturan::label($this->tab) as $kunci => $teks) {
            $label['nilai.'.$kunci] = $teks;
        }

        return $label;
    }

    private function bersihkanPesan(): void
    {
        $this->pesanSukses = null;
        $this->galat = null;
    }

    private function tabSah(string $tab): bool
    {
        return in_array($tab, GrupPengaturan::values(), true);
    }

    public function render(): View
    {
        $grup = GrupPengaturan::from($this->tab);
        $baris = $this->barisTampil($grup);

        return view('livewire.admin.pengaturan', [
            'judul' => 'Site Settings',
            'daftarTab' => collect(GrupPengaturan::cases())->map(fn (GrupPengaturan $g): array => [
                'nilai' => $g->value,
                'label' => $g->label(),
                'ikon' => $g->ikon(),
            ]),
            'grup' => $grup,
            'baris' => $baris,
            'kelompokNotif' => $grup === GrupPengaturan::Notifikasi
                ? $this->kelompokNotifikasi($baris)
                : [],
        ])->layout('layouts.admin', ['judul' => 'Site Settings', 'bagian' => __('site.admin.nav.situs')]);
    }

    /**
     * Kelompokkan sakelar tab Notifications menjadi kartu terpisah dan urut
     * sesuai alur kerja: lonceng panel, email pembeli, email admin, lalu push.
     *
     * @param  Collection<int, array<string, mixed>>  $baris
     * @return array<int, array{judul: string, deskripsi: string, ikon: string, baris: Collection<int, array<string, mixed>>}>
     */
    private function kelompokNotifikasi(Collection $baris): array
    {
        $definisi = [
            'panel' => [
                'judul' => 'Panel notifications',
                'deskripsi' => 'Items shown in the admin panel bell and notification list.',
                'ikon' => 'bell',
                'urutan' => [
                    'notif_item_pesanan_siap_kirim',
                    'notif_item_hampir_batal',
                    'notif_item_stok_habis',
                    'notif_item_stok_menipis',
                    'notif_item_masuk_keranjang',
                ],
            ],
            'pembeli' => [
                'judul' => 'Email & WhatsApp to customer',
                'deskripsi' => 'Order updates sent to the buyer, in order of the order lifecycle.',
                'ikon' => 'mail',
                'urutan' => [
                    'notif_kirim_dibuat',
                    'notif_kirim_dibayar',
                    'notif_kirim_dikirim',
                    'notif_kirim_selesai',
                    'notif_kirim_batal',
                    'notif_kirim_ongkir',
                    'notif_kirim_bukti_ditolak',
                ],
            ],
            'admin' => [
                'judul' => 'Email to admin',
                'deskripsi' => 'Internal order alerts sent to Admin email (Settings → Email (SMTP)).',
                'ikon' => 'shield',
                'urutan' => [
                    'notif_kirim_admin_baru',
                    'notif_kirim_admin_selesai',
                ],
            ],
            'push' => [
                'judul' => 'Admin device push',
                'deskripsi' => 'Browser push to subscribed admin devices, with optional email fallback.',
                'ikon' => 'phone',
                'urutan' => [
                    'notif_push_perangkat',
                    'notif_push_surel_cadangan',
                ],
            ],
        ];

        $tersedia = $baris->keyBy('kunci');
        $terpakai = [];
        $hasil = [];

        foreach ($definisi as $kunciKelompok => $kel) {
            $isi = collect($kel['urutan'])
                ->map(fn (string $kunci) => $tersedia->get($kunci))
                ->filter()
                ->values();

            $terpakai = array_merge($terpakai, $isi->pluck('kunci')->all());

            if ($isi->isNotEmpty()) {
                $hasil[] = [
                    'judul' => $kel['judul'],
                    'deskripsi' => $kel['deskripsi'],
                    'ikon' => $kel['ikon'],
                    'baris' => $isi,
                ];
            }
        }

        $sisa = $baris->reject(fn (array $b) => in_array($b['kunci'], $terpakai, true))->values();

        if ($sisa->isNotEmpty()) {
            $hasil[] = [
                'judul' => 'Other',
                'deskripsi' => 'Additional notification settings.',
                'ikon' => 'info',
                'baris' => $sisa,
            ];
        }

        return $hasil;
    }

    /**
     * Metadata kolom untuk tab aktif. Nilai rahasia diganti penanda kosong dan
     * tidak pernah ikut ke tampilan.
     *
     * @return Collection<int, array{kunci: string, label: string|null, tipe: string, opsi: array<mixed>, rahasia: bool, terisi: bool, bantuan: string|null}>
     */
    private function barisTampil(GrupPengaturan $grup): Collection
    {
        // Lewat KomponenPengaturan supaya ikut tersaring: baris yang definisinya
        // sudah dibuang dari DefinisiPengaturan tidak boleh muncul lagi di tab.
        return KomponenPengaturan::barisGrup($grup->value)
            ->map(fn (Setting $s): array => [
                'kunci' => $s->key,
                'label' => $s->label,
                'tipe' => $s->type,
                'opsi' => $s->options_json ?? [],
                'rahasia' => $s->is_encrypted,
                'terisi' => $s->is_encrypted && filled($s->value),
                'bantuan' => $this->bantuan($s->key),
            ]);
    }

    /** Keterangan tambahan di bawah kolom. Tidak semua kunci punya. */
    private function bantuan(string $kunci): ?string
    {
        return match ($kunci) {
            'whatsapp_number' => 'International format without a plus sign, e.g. 628123456789.',
            'whatsapp_message_template' => 'Available placeholders: {nama_produk}, {url_produk}, {nama_toko}.',
            'maps_embed' => __('site.msg2.pengaturan.maps_hint'),
            'paypal_client_id', 'paypal_client_secret' => __('site.msg2.pengaturan.nilai_tersembunyi'),
            'paypal_client_id_sandbox' => 'PayPal Developer → Apps & Credentials → Sandbox → aplikasi kamu. Client ID boleh terlihat; Secret hanya ditampilkan sekali.',
            'paypal_client_secret_sandbox' => 'Pasangan Secret untuk Sandbox. Biarkan kosong jika tidak ingin mengganti.',
            'paypal_client_id_live' => 'PayPal Developer → Apps & Credentials → Live → aplikasi kamu (butuh akun PayPal Business terverifikasi).',
            'paypal_client_secret_live' => 'Pasangan Secret untuk Live. Biarkan kosong jika tidak ingin mengganti.',
            'paypal_webhook_id_sandbox' => 'URL webhook: '.route('front.paypal.webhook').' — buat di PayPal Developer → aplikasi Sandbox → Webhooks, lalu salin Webhook ID ke sini.',
            'paypal_webhook_id_live' => 'URL webhook: '.route('front.paypal.webhook').' — buat di PayPal Developer → aplikasi Live → Webhooks, lalu salin Webhook ID ke sini.',
            'paypal_mode' => 'Sandbox untuk uji coba, Live untuk transaksi sungguhan. Pastikan kredensial dan webhook ID untuk mode yang dipilih sudah terisi.',
            'payment_mode' => 'PayPal = hanya PayPal; Both = PayPal + transfer manual; Manual = transfer saja.',
            'manual_bank_accounts' => 'Rekening tampil di footer dan halaman pembayaran manual. Hanya dipakai bila Payment mode manual atau both; PayPal tampil otomatis untuk paypal atau both.',
            'order_processing_estimate' => 'Ditampilkan di email "Payment received" ke pembeli sebagai estimasi waktu produksi/persiapan sebelum dikirim, misalnya: 1–2 business days.',
            'recaptcha_site_key' => 'Kunci situs Google reCAPTCHA di form checkout dan lacak pesanan (Track Order). Mendukung reCAPTCHA v3 (skor, tanpa checkbox) maupun reCAPTCHA v2 Checkbox secara otomatis. Jika ingin kotak centang "I\'m not a robot" tampil di form, buat kunci jenis reCAPTCHA v2 → Checkbox di Google reCAPTCHA Admin Console lalu ganti Site Key & Secret Key di sini. Jangan pilih Enterprise atau v2 Invisible.',
            'recaptcha_secret_key' => 'Secret key disimpan terenkripsi dan tidak pernah ditampilkan lagi. reCAPTCHA aktif di checkout dan Track Order otomatis bila Site Key dan Secret Key keduanya terisi; kosongkan salah satunya untuk menonaktifkan.',
            'order_prefix' => 'Used as the order number prefix, e.g. IK-20261017-0001.',
            'low_stock_threshold' => 'The low-stock warning appears when remaining stock reaches this number.',
            'maintenance_mode' => 'When enabled, visitors see the maintenance page. The admin panel remains accessible.',
            'notif_item_stok_habis' => __('site.msg2.pengaturan.bantuan_stok_habis'),
            'notif_item_stok_menipis' => __('site.msg2.pengaturan.bantuan_stok_menipis'),
            'notif_item_pesanan_siap_kirim' => __('site.msg2.pengaturan.bantuan_perlu_dikirim'),
            'notif_item_hampir_batal' => __('site.msg2.pengaturan.bantuan_hampir_batal'),
            'notif_item_masuk_keranjang' => __('site.msg2.pengaturan.bantuan_keranjang'),
            'notif_kirim_dibuat' => 'Sent to the buyer when a new order arrives.',
            'notif_kirim_dibayar' => 'Sent to the buyer after payment is verified.',
            'notif_kirim_dikirim' => 'Sent to the buyer when an order becomes shipped.',
            'notif_kirim_selesai' => 'Sent to the buyer when the order is completed.',
            'notif_kirim_batal' => 'Sent to the buyer when the order is cancelled, including the cancellation reason.',
            'notif_kirim_ongkir' => 'Sent to the buyer when an international shipping quote is ready.',
            'notif_kirim_bukti_ditolak' => 'Sent to the buyer when a payment proof is rejected so they can upload again.',
            'notif_kirim_admin_baru' => 'Sent to Admin email (Settings → Email) when a new order arrives.',
            'notif_kirim_admin_selesai' => 'Summary email to the admin when an order is completed.',
            'notif_push_perangkat' => __('site.msg2.pengaturan.bantuan_push'),
            'notif_push_surel_cadangan' => 'If push cannot be delivered — no subscribed device or the push service is down — send an email to the admin instead.',
            'email_pembeli_dibuat',
            'email_pembeli_dibayar',
            'email_pembeli_dikirim',
            'email_pembeli_selesai',
            'email_pembeli_dibatalkan',
            'email_pembeli_ongkir',
            'email_pembeli_bukti_ditolak' => 'Main message of the customer email for this stage, pre-filled with the default text. Edit as needed; if this field is empty, the default text is used automatically. Placeholders are replaced when the email is sent.',
            'email_pembeli_footer' => 'Closing note at the bottom of every customer order email, pre-filled with the default (help line and signature). Empty = default.',
            'email_admin_baru',
            'email_admin_selesai' => 'Main message of the admin order email, pre-filled with the default text. Edit as needed; if this field is empty, the default text is used automatically. Placeholders are replaced when the email is sent.',
            'email_admin_footer' => 'Closing line at the bottom of every admin order email, pre-filled with the default. Empty = default.',
            default => null,
        };
    }
}
