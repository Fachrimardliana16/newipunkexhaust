<?php

namespace App\Jobs;

use App\Mail\PesananAdmin;
use App\Models\Order;
use App\Support\LogSurel;
use App\Support\Pengaturan;
use App\Support\SurelAman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Memberi tahu pemilik toko lewat email.
 *
 * Dipisah dari KirimNotifikasiPesanan (yang mengurus pembeli) karena tiga
 * alasan yang berbeda dari sekadar "rapi":
 *
 *   1. TUJUANNYA BERBEDA. KirimNotifikasiPesanan memakai alamat pembeli dari
 *      pesanan itu sendiri. Job ini memakai alamat toko dari pengaturan.
 *   2. KEGAGALANNYA TIDAK BOLEH SALING MENJATUHKAN. Kalau email pembeli gagal,
 *      admin tetap harus tahu ada pesanan masuk. Digabung dalam satu job,
 *      satu exception di tengah berarti keduanya berhenti.
 *   3. PEMICUANNYA BEDA. Pembeli diberi tahu saat pesanan dibuat, dibayar, dan
 *      dikirim. Admin hanya saat pesanan MASUK dan SELESAI — kejadian lain
 *      dilakukan admin sendiri, jadi mengabarinya hanya menambah kebisingan.
 *
 * Alamat tujuan diambil dari pengaturan (bukan config), supaya pemilik toko
 * dapat mengubahnya dari panel tanpa menyentuh berkas .env di server.
 */
class KirimNotifikasiAdmin implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $pesananId,
        public readonly string $kejadian = PesananAdmin::BARU,
    ) {}

    public function handle(): void
    {
        $pesanan = Order::query()->with(['items', 'user'])->find($this->pesananId);

        if ($pesanan === null) {
            return;
        }

        $pembeli = $pesanan->emailPenerima();
        $tujuan = $this->tujuan($pembeli);

        if ($tujuan === []) {
            // Tidak ada alamat tujuan: bukan kegagalan, hanya belum diatur
            // atau seluruh alamat admin sama dengan email pembeli.
            // Dicatat sekali supaya tidak menjadi misteri "mengapa tidak ada
            // email padahal pesanan masuk".
            Log::info('Notifikasi admin dilewati: alamat tujuan admin belum diisi atau sama dengan email pembeli', [
                'pesanan' => $pesanan->order_number,
            ]);

            return;
        }

        /* CC dari pengaturan `contact_email_cc`.
         *
         * Berguna saat pesanan perlu diketahui orang kedua — staf gudang
         * atau pemilik kedua — tanpa menjadikannya penerima utama.
         * Sebelumnya kolom ini ada di panel tetapi tidak dibaca kode mana
         * pun, jadi mengisinya tidak berpengaruh apa-apa.
         *
         * Alamatnya disaring sama seperti tujuan: satu alamat salah ketik
         * tidak boleh menggagalkan seluruh pengiriman. */
        $cc = $this->cc($pembeli);
        $mailable = new PesananAdmin($pesanan, $this->kejadian);
        $log = LogSurel::mulai(
            'pesanan-admin:'.$pesanan->id.':'.$this->kejadian.':'.LogSurel::sidik(implode(',', $tujuan)),
            'pesanan_admin',
            array_merge($tujuan, $cc),
            $mailable->envelope()->subject,
            $this->kejadian,
            $pesanan->id,
        );

        try {
            $pesan = Mail::to($tujuan);

            if ($cc !== []) {
                $pesan->cc($cc);
            }

            $pesan->send($mailable);
            LogSurel::terkirim($log);

            Log::info('Notifikasi admin terkirim', [
                'pesanan' => $pesanan->order_number,
                'kejadian' => $this->kejadian,
                'tujuan' => count($tujuan),
            ]);
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);

            // Dicatat LALU diteruskan. Menelannya membuat antrean menganggap
            // job berhasil dan melewati seluruh percobaan ulang; pesanan tetap
            // tersimpan, dan kegagalan email tidak pernah mengubah statusnya.
            Log::warning('Notifikasi admin gagal terkirim', [
                'pesanan' => $pesanan->order_number,
                'sebab' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Alamat CC, dari pengaturan `contact_email_cc`.
     *
     * Dipisah dari tujuan() karena artinya berbeda: penerima utama menentukan
     * SIAPA yang harus bertindak, sedangkan CC hanya "ikut tahu". Alamat yang
     * juga sudah menjadi penerima utama dibuang dari CC supaya tidak menerima
     * email yang sama dua kali.
     *
     * @return array<int, string>
     */
    private function cc(?string $pembeli = null): array
    {
        $toko = Pengaturan::instance();
        $pembeliBawah = mb_strtolower(trim((string) $pembeli));

        $kandidat = collect(explode(',', (string) $toko->teks('contact_email_cc', '')))
            ->map(fn (string $s) => trim($s))
            ->filter(fn (string $s) => SurelAman::valid($s))
            ->reject(fn (string $s) => $pembeliBawah !== '' && mb_strtolower($s) === $pembeliBawah)
            ->unique(fn (string $s) => mb_strtolower($s))
            ->values()
            ->all();

        $tujuanBawah = array_map(fn (string $s) => mb_strtolower($s), $this->tujuan($pembeli));

        return array_values(array_filter(
            $kandidat,
            fn (string $s) => ! in_array(mb_strtolower($s), $tujuanBawah, true),
        ));
    }

    /**
     * Alamat tujuan, dari pengaturan toko.
     *
     * `admin_email` didahulukan; `contact_email` menjadi cadangan supaya toko
     * yang sudah mengisi alamat kontak tidak perlu mengisi kolom baru.
     *
     * Hasilnya larik karena pemilik toko mungkin ingin pesanan masuk ke lebih
     * dari satu alamat (mis. pemilik + staf gudang). Koma sebagai pemisah.
     *
     * @return array<int, string>
     */
    private function tujuan(?string $pembeli = null): array
    {
        $toko = Pengaturan::instance();

        /* admin_email adalah tujuan utama. contact_email (alamat publik toko)
         * hanya dipakai sebagai cadangan bila admin_email kosong/tidak sah —
         * bukan penerima tambahan. Tujuannya ganda: email internal tidak
         * pernah dikirim ke alamat publik/pembeli tanpa disengaja.
         *
         * Alamat yang sama dengan email pembeli juga dibuang: notifikasi
         * internal tidak boleh sampai ke kotak masuk pembeli, termasuk saat
         * pemilik toko menguji checkout memakai alamatnya sendiri.
         *
         * @return array<int, string>
         */
        $dariAdmin = collect(explode(',', (string) $toko->teks('admin_email', '')))
            ->map(fn (string $s) => trim($s))
            ->filter(fn (string $s) => SurelAman::valid($s));

        if ($dariAdmin->isEmpty()) {
            $dariAdmin = collect(explode(',', (string) $toko->teks('contact_email', '')))
                ->map(fn (string $s) => trim($s))
                ->filter(fn (string $s) => SurelAman::valid($s));
        }

        $pembeliBawah = mb_strtolower(trim((string) $pembeli));

        return $dariAdmin
            ->reject(fn (string $s) => $pembeliBawah !== '' && mb_strtolower($s) === $pembeliBawah)
            ->unique(fn (string $s) => mb_strtolower($s))
            ->values()
            ->all();
    }
}
