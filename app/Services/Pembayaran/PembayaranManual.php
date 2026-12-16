<?php

namespace App\Services\Pembayaran;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Jobs\KirimNotifikasiPesanan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Gambar\PengecilGambar;
use App\Services\StatusPesananService;
use App\Support\CatatanAktivitas;
use App\Support\HargaDolar;
use App\Support\Pengaturan;
use App\Support\SakelarNotifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Pembayaran transfer manual (checklist F9-05).
 *
 * Alurnya: pembeli mentransfer, mengunggah bukti, admin memeriksa, lalu
 * menandai lunas. Bukti transfer adalah gambar atau PDF yang menyebut nominal
 * dan nama pengirim — data yang cukup untuk menyalahgunakan rekening, jadi
 * berkasnya disimpan di disk privat dan hanya dapat diambil lewat rute
 * bertanda tangan.
 *
 * Batas unggahan tiga berkas per jam per pesanan. Tanpa batas itu, satu
 * pesanan dapat dipenuhi ratusan berkas, dan itu menghabiskan ruang disk
 * sekaligus membuat pemeriksaan manual mustahil.
 */
class PembayaranManual
{
    private const MAKS_PER_JAM = 3;

    public function __construct(private readonly PengecilGambar $pengecil) {}

    /**
     * Menerima bukti transfer.
     *
     * @return array{bukti: string, pesan: string}
     */
    public function unggahBukti(Order $pesanan, UploadedFile $berkas, ?string $catatan = null): array
    {
        $kunci = 'bukti-bayar:'.$pesanan->id;

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PER_JAM)) {
            $detik = RateLimiter::availableIn($kunci);

            throw ValidationException::withMessages([
                'bukti' => sprintf(
                    'Proof has been uploaded %d times for this order. Try again in %d minutes.',
                    self::MAKS_PER_JAM,
                    (int) ceil($detik / 60),
                ),
            ]);
        }

        // Pesanan yang sudah lunas tidak menerima bukti lagi: kalau ada
        // pembayaran kedua, itu harus diselesaikan sebagai pengembalian dana,
        // bukan diam-diam menumpuk bukti baru.
        if ($pesanan->payment_status === StatusPembayaran::Paid) {
            throw ValidationException::withMessages([
                'bukti' => 'This order is already paid. Contact us if a duplicate payment occurred.',
            ]);
        }

        if ($pesanan->status === StatusPesanan::Cancelled) {
            throw ValidationException::withMessages([
                'bukti' => 'This order has been cancelled and cannot accept payment.',
            ]);
        }

        // Bukti transfer hanya untuk pesanan yang memang memilih transfer
        // manual. Tanpa pemeriksaan ini, pembeli PayPal dapat mengunggah bukti
        // transfer dan membuat pesanan tampak menunggu verifikasi padahal
        // pembayarannya lewat gateway.
        if ($pesanan->payment_method !== MetodePembayaran::Manual) {
            throw ValidationException::withMessages([
                'bukti' => 'This order uses PayPal, not manual transfer. Continue the payment from your order page.',
            ]);
        }

        $this->periksa($berkas);

        $jalur = $this->simpan($pesanan, $berkas);

        try {
            DB::transaction(function () use ($pesanan, $jalur, $catatan): void {
                // Kunci pesanan dan periksa ulang di dalam transaksi: pembatalan
                // otomatis dapat berjalan di antara pemeriksaan di atas dan
                // penyimpanan bukti.
                $terkunci = Order::query()->whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

                if ($terkunci->payment_status === StatusPembayaran::Paid) {
                    throw ValidationException::withMessages([
                        'bukti' => 'This order is already paid. Contact us if a duplicate payment occurred.',
                    ]);
                }

                if ($terkunci->status === StatusPesanan::Cancelled) {
                    throw ValidationException::withMessages([
                        'bukti' => 'This order has been cancelled and cannot accept payment.',
                    ]);
                }

                if ($terkunci->payment_method !== MetodePembayaran::Manual) {
                    throw ValidationException::withMessages([
                        'bukti' => 'This order uses PayPal, not manual transfer. Continue the payment from your order page.',
                    ]);
                }

                Payment::query()->create([
                    'order_id' => $terkunci->id,
                    'provider' => 'manual',
                    'provider_status' => 'menunggu-verifikasi',
                    'amount' => $terkunci->grand_total,
                    'currency' => $terkunci->currency ?? HargaDolar::MATA,
                    'proof_path' => $jalur,
                    'payload_json' => $catatan === null ? null : ['catatan_pembeli' => $catatan],
                ]);

                $terkunci->update(['payment_status' => StatusPembayaran::Pending]);

                CatatanAktivitas::catat('pembayaran.bukti-diunggah', [
                    'order_number' => $terkunci->order_number,
                ], null, $terkunci);
            }, 3);
        } catch (Throwable $e) {
            // Jangan tinggalkan berkas yatim bila pesanan sudah berubah keadaan.
            Storage::disk('local')->delete($jalur);

            throw $e;
        }

        RateLimiter::hit($kunci, 3600);

        return [
            'bukti' => $jalur,
            'pesan' => 'Transfer proof received. We review it within one business day.',
        ];
    }

    /**
     * Memeriksa berkas bukti.
     *
     * Tipe dideteksi dari isi berkas, bukan dari ekstensi. Bukti transfer
     * adalah berkas paling menarik untuk disalahgunakan: berkas berkedok gambar
     * yang berisi kode, atau PDF yang sebenarnya bukan PDF.
     */
    private function periksa(UploadedFile $berkas): void
    {
        $jalur = $berkas->getRealPath() ?: $berkas->getPathname();

        if ($jalur === '' || ! is_file($jalur)) {
            throw ValidationException::withMessages(['bukti' => 'The file could not be received by the server.']);
        }

        $ukuranKb = (int) ceil(filesize($jalur) / 1024);
        $batasKb = (int) config('iksan.uploads.image_max_kb', 5120);

        if ($ukuranKb > $batasKb) {
            throw ValidationException::withMessages([
                'bukti' => sprintf('The file is %d KB, above the %d KB limit.', $ukuranKb, $batasKb),
            ]);
        }

        $isi = (string) @file_get_contents($jalur);

        if ($isi === '') {
            throw ValidationException::withMessages(['bukti' => 'The file content could not be read.']);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) @$finfo->buffer($isi);

        $diizinkan = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (! in_array($mime, $diizinkan, true)) {
            throw ValidationException::withMessages([
                'bukti' => 'Proof must be a JPG, PNG, WebP, or PDF file. Detected type "'
                    .($mime === '' ? 'tidak dikenal' : $mime).'".',
            ]);
        }

        // PDF yang sah selalu dimulai dengan %PDF-. Berkas yang mengaku PDF
        // tetapi isinya lain ditolak di sini.
        if ($mime === 'application/pdf' && ! str_starts_with($isi, '%PDF-')) {
            throw ValidationException::withMessages(['bukti' => 'The file is not a valid PDF.']);
        }

        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesizefromstring($isi);

            if ($info === false) {
                throw ValidationException::withMessages(['bukti' => 'The file content is not a valid image.']);
            }

            if (min($info[0], $info[1]) < 100) {
                throw ValidationException::withMessages([
                    'bukti' => 'The image is too small to read. Upload a clearer screenshot.',
                ]);
            }
        }
    }

    /**
     * Menyimpan bukti di disk privat.
     *
     * Bukan disk publik: bukti transfer memuat nama pengirim, nomor rekening,
     * dan nominal. Berkas seperti itu tidak boleh dapat diambil hanya dengan
     * menebak alamatnya.
     */
    private function simpan(Order $pesanan, UploadedFile $berkas): string
    {
        $folder = 'bukti-bayar/'.$pesanan->ulid;
        $jalurAsal = $berkas->getRealPath() ?: $berkas->getPathname();
        $mime = (string) @mime_content_type($jalurAsal);

        // Bukti berupa foto dikompres ke WebP sebelum disimpan. Yang berupa PDF
        // tetap disimpan apa adanya karena bukan gambar dan tidak dapat
        // dilewatkan GD.
        if (str_starts_with($mime, 'image/')) {
            $isi = $this->pengecil->kompresKeWebp($jalurAsal);
            $jalur = $folder.'/'.Str::ulid()->toString().'.webp';

            if (! Storage::disk('local')->put($jalur, $isi)) {
                throw new RuntimeException('Bukti gagal disimpan.');
            }

            return $jalur;
        }

        // Nama dan ekstensi ditentukan server. Ekstensi kiriman klien tidak
        // dipakai: bukti yang lolos pemeriksaan di sini pasti PDF, jadi
        // ekstensinya pun harus .pdf — bukan nama seperti ".php" yang ikut
        // tersimpan meskipun isinya PDF.
        $nama = Str::ulid()->toString().'.pdf';

        $jalur = $berkas->storeAs($folder, $nama, 'local');

        if (! is_string($jalur)) {
            throw new RuntimeException('Bukti gagal disimpan.');
        }

        return $jalur;
    }

    /**
     * Memverifikasi pembayaran dan menandai pesanan lunas.
     *
     * Perpindahan status pesanan diserahkan ke StatusPesananService, bukan
     * menulis kolomnya langsung. Service itu yang mengurus stok: pesanan lunas
     * masih menahan stok, dan melewatinya akan membuat stok fisik berkurang
     * dua kali atau tidak sama sekali.
     */
    public function verifikasi(Payment $pembayaran, ?int $olehId = null): Order
    {
        $pesanan = $pembayaran->order()->firstOrFail();

        if ($pembayaran->terverifikasi()) {
            return $pesanan;
        }

        if ($pembayaran->provider !== MetodePembayaran::Manual) {
            throw new RuntimeException('Only manual transfer proofs can be verified here.');
        }

        if ($pembayaran->provider_status !== 'menunggu-verifikasi') {
            throw new RuntimeException('This payment proof is no longer awaiting verification.');
        }

        // Pesanan batal tidak dapat dipulihkan: completed dan cancelled adalah
        // status akhir. Uang yang masuk setelah pembatalan harus
        // diselesaikan di luar pesanan ini (refund atau pesanan baru).
        if ($pesanan->status === StatusPesanan::Cancelled) {
            throw new RuntimeException('This order was cancelled and cannot be marked as paid. Refund the payment or create a new order.');
        }

        $baru = false;

        $pesanan = DB::transaction(function () use ($pembayaran, $olehId, &$baru): Order {
            // Kunci bukti dan pesanan. Dua admin yang memverifikasi dua bukti
            // berbeda pada saat bersamaan tidak boleh memindahkan status dua
            // kali atau menyelesaikan stok dua kali.
            $bayar = Payment::query()->whereKey($pembayaran->getKey())->lockForUpdate()->firstOrFail();
            $terkunci = Order::query()->whereKey($bayar->order_id)->lockForUpdate()->firstOrFail();

            if ($bayar->terverifikasi()) {
                return $terkunci;
            }

            if ($bayar->provider !== MetodePembayaran::Manual || $bayar->provider_status !== 'menunggu-verifikasi') {
                throw new RuntimeException('This payment proof is no longer awaiting verification.');
            }

            if ($terkunci->status === StatusPesanan::Cancelled) {
                throw new RuntimeException('This order was cancelled and cannot be marked as paid. Refund the payment or create a new order.');
            }

            $bayar->update([
                'provider_status' => 'terverifikasi',
                'verified_by' => $olehId ?? auth()->id(),
                'verified_at' => now(),
            ]);

            $terkunci->update(['payment_status' => StatusPembayaran::Paid]);

            if ($terkunci->status === StatusPesanan::Pending) {
                app(StatusPesananService::class)->pindah(
                    $terkunci,
                    StatusPesanan::Paid,
                    $olehId === null ? null : User::query()->find($olehId),
                    'Manual payment verified.',
                );
            }

            CatatanAktivitas::catat('pembayaran.diverifikasi', [
                'order_number' => $terkunci->order_number,
            ], $olehId, $terkunci);

            $baru = true;

            return $terkunci->fresh();
        }, 3);

        // Dikirim setelah transaksi selesai, bukan di dalamnya.
        if ($baru && SakelarNotifikasi::kirimAktif('kirim_saat_dibayar')) {
            KirimNotifikasiPesanan::dispatch(
                $pesanan->id,
                KirimNotifikasiPesanan::KEJADIAN_DIBAYAR,
            );
        }

        return $pesanan;
    }

    /** Menolak bukti. Pesanan kembali belum bayar, pembeli dapat mengunggah ulang. */
    public function tolak(Payment $pembayaran, string $alasan, ?int $olehId = null): Order
    {
        $pesanan = $pembayaran->order()->firstOrFail();

        if ($pembayaran->terverifikasi()) {
            throw new RuntimeException('A verified payment cannot be rejected.');
        }

        if ($pembayaran->provider !== MetodePembayaran::Manual) {
            throw new RuntimeException('Only manual transfer proofs can be rejected here.');
        }

        if ($pembayaran->provider_status !== 'menunggu-verifikasi') {
            throw new RuntimeException('This payment proof is no longer awaiting verification.');
        }

        $pesanan = DB::transaction(function () use ($pembayaran, $alasan, $olehId): Order {
            $bayar = Payment::query()->whereKey($pembayaran->getKey())->lockForUpdate()->firstOrFail();
            $terkunci = Order::query()->whereKey($bayar->order_id)->lockForUpdate()->firstOrFail();

            if ($bayar->terverifikasi()) {
                throw new RuntimeException('A verified payment cannot be rejected.');
            }

            if ($bayar->provider !== MetodePembayaran::Manual || $bayar->provider_status !== 'menunggu-verifikasi') {
                throw new RuntimeException('This payment proof is no longer awaiting verification.');
            }

            // `verified_at` TIDAK diisi: kolom itu menandai pembayaran sah.
            // Mengisinya pada penolakan membuat bukti yang ditolak terbaca
            // sebagai bukti terverifikasi di panel dan di model.
            $bayar->update([
                'provider_status' => 'ditolak',
                'payload_json' => array_merge((array) $bayar->payload_json, [
                    'alasan_penolakan' => $alasan,
                    'ditolak_oleh' => $olehId ?? auth()->id(),
                    'ditolak_pada' => now()->toIso8601String(),
                ]),
            ]);

            // Turunkan status pembayaran hanya bila benar-benar tidak ada lagi
            // dasar untuk menyebut pesanan ini terbayar: tidak ada bukti lain
            // yang menunggu, tidak ada pembayaran terverifikasi, dan pesanan
            // sendiri belum berstatus lunas.
            $masihMenunggu = Payment::query()
                ->where('order_id', $terkunci->id)
                ->where('id', '!=', $bayar->id)
                ->where('provider_status', 'menunggu-verifikasi')
                ->exists();

            $adaTerbayar = Payment::query()
                ->where('order_id', $terkunci->id)
                ->where('id', '!=', $bayar->id)
                ->where('provider_status', 'terverifikasi')
                ->whereNotNull('verified_at')
                ->exists();

            if (! $masihMenunggu
                && ! $adaTerbayar
                && $terkunci->payment_status !== StatusPembayaran::Paid
                && $terkunci->status === StatusPesanan::Pending) {
                $terkunci->update(['payment_status' => StatusPembayaran::Unpaid]);
            }

            CatatanAktivitas::catat('pembayaran.ditolak', [
                'order_number' => $terkunci->order_number,
                'alasan' => $alasan,
            ], $olehId, $terkunci);

            return $terkunci->fresh();
        }, 3);

        if (SakelarNotifikasi::kirimAktif('kirim_saat_bukti_ditolak')) {
            KirimNotifikasiPesanan::dispatch(
                $pesanan->id,
                KirimNotifikasiPesanan::KEJADIAN_BUKTI_DITOLAK,
                $alasan,
            );
        }

        return $pesanan;
    }

    /**
     * Rekening tujuan transfer.
     *
     * Disimpan sebagai SATU pengaturan JSON terenkripsi bernama
     * `manual_bank_accounts`, berisi daftar rekening — bukan tiga kunci
     * terpisah. Encrypted karena nomor rekening memuat data yang tidak boleh
     * terbaca dari basis data saja.
     *
     * Daftar, bukan satu rekening: toko yang punya rekening di beberapa bank
     * perlu menampilkan semuanya, dan pembeli memilih yang paling mudah.
     *
     * @return array<int, array{bank: string, nomor: string, atas_nama: string}>
     */
    public function daftarRekening(): array
    {
        // Dibaca lewat model, bukan lewat kueri mentah.
        //
        // Kolom `value` memakai cast NilaiPengaturan yang mendekripsi sendiri
        // ketika `is_encrypted` benar. Membaca lewat kueri mentah menghasilkan
        // teks terenkripsi, dan json_decode atasnya selalu gagal — rekening
        // tampak kosong padahal isinya ada.
        try {
            $mentah = Setting::query()->where('key', 'manual_bank_accounts')->first()?->value;
        } catch (Throwable) {
            return [];
        }

        if (blank($mentah)) {
            return [];
        }

        $data = json_decode((string) $mentah, true);

        if (! is_array($data)) {
            return [];
        }

        $hasil = [];

        foreach ($data as $satu) {
            if (! is_array($satu)) {
                continue;
            }

            $bank = trim((string) ($satu['bank'] ?? ''));
            $nomor = trim((string) ($satu['number'] ?? $satu['nomor'] ?? ''));
            $nama = trim((string) ($satu['holder'] ?? $satu['atas_nama'] ?? ''));

            if ($bank === '' || $nomor === '') {
                continue;
            }

            $hasil[] = ['bank' => $bank, 'nomor' => $nomor, 'atas_nama' => $nama];
        }

        return $hasil;
    }

    /** Rekening pertama, untuk pesan yang hanya perlu menyebut satu. */
    public function rekeningTujuan(): array
    {
        return $this->daftarRekening()[0] ?? ['bank' => '', 'nomor' => '', 'atas_nama' => ''];
    }

    /** Apakah rekening sudah diisi. Tanpa ini, pembeli tidak tahu harus transfer ke mana. */
    public function rekeningLengkap(): bool
    {
        return $this->daftarRekening() !== [];
    }

    /** URL bertanda tangan untuk melihat bukti, berlaku 15 menit (checklist F10-09). */
    public function urlBukti(Payment $pembayaran): ?string
    {
        if (blank($pembayaran->proof_path)) {
            return null;
        }

        return URL::temporarySignedRoute(
            'admin.payments.proof',
            now()->addMinutes(15),
            ['payment' => $pembayaran->ulid],
        );
    }

    public function hapusBukti(Payment $pembayaran): void
    {
        if (blank($pembayaran->proof_path)) {
            return;
        }

        try {
            Storage::disk('local')->delete($pembayaran->proof_path);
        } catch (Throwable) {
            // Berkas yang sudah tidak ada bukan masalah.
        }
    }
}
