<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\CatatanAktivitas;
use App\Support\Galat;
use App\Support\PencadangBasisData;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Throwable;

/**
 * Cadangan basis data (halaman panel).
 *
 * Perintah `iksan:backup` sudah ada dan dijadwalkan tiap hari 02.00, tetapi
 * penjadwal hanya berjalan bila ada cron atau `schedule:work` yang menyala.
 * Tanpa halaman ini, satu-satunya cara membuat cadangan adalah masuk ke
 * terminal mesin — dan admin yang tidak punya akses terminal tidak punya
 * cadangan sama sekali.
 *
 * Yang ditawarkan di sini bukan pengaturan penjadwalan, melainkan dua tombol
 * yang tidak bisa ditawar: buat cadangan SEKARANG, dan unduh salinan terbaru
 * ke komputer sendiri. Yang kedua penting karena cadangan yang hanya hidup di
 * disk yang sama dengan basis datanya tidak menolong kalau disknya mati.
 */
#[Layout('layouts.admin')]
class CadanganPanel extends KomponenAdmin
{
    public ?string $pesan = null;

    public ?string $galat = null;

    public bool $sedangJalan = false;

    /** Jumlah salinan yang dijaga perintah backup. */
    public int $simpan = 14;

    public function buat(): void
    {
        // Membuat cadangan menyentuh basis data seluruhnya dan menyalin
        // beberapa megabita. Hanya Super Admin, sebatas aturSitus: tindakan
        // ini mengubah berkas di server, bukan sekadar data di basis data.
        $this->authorize('aturSitus', User::class);

        $this->galat = null;
        $this->pesan = null;
        $this->sedangJalan = true;

        try {
            // Dijalankan sebagai perintah artisan, bukan salinan berkas di sini:
            // perintah itu sudah memeriksa ruang disk, menolak berkas rusak,
            // membersihkan salinan lama, dan mencatat kegagalan. Menulis ulang
            // logika itu di komponen berarti dua salinan yang bisa berbeda.
            $kode = Artisan::call('iksan:backup', ['--simpan' => $this->simpan]);
            $keluaran = trim(Artisan::output());

            // Perintah mengembalikan FAILURE tanpa melempar exception: disk
            // penuh, berkas rusak, folder tak bisa dibuat. Kode keluaran adalah
            // satu-satunya penanda yang dapat dipercaya — jangan menebak dari
            // potongan teks keluarannya.
            if ($kode !== 0) {
                $this->galat = $keluaran !== '' ? $keluaran : 'Backup failed.';
                $this->pesan = null;

                return;
            }

            $this->pesan = $keluaran !== '' ? $keluaran : 'Backup created.';
        } catch (Throwable $e) {
            $this->galat = __('site.msg.cadangan.gagal', ['pesan' => Galat::denganKode($e)]);

            CatatanAktivitas::catat('backup.gagal', [
                'sebab' => $e->getMessage(),
                'dari' => 'panel',
            ]);
        } finally {
            $this->sedangJalan = false;
        }
    }

    /** Membuat arsip backup penuh proyek (source + media + dump basis data). */
    public function buatProyek(): void
    {
        $this->authorize('aturSitus', User::class);

        $this->galat = null;
        $this->pesan = null;
        $this->sedangJalan = true;

        try {
            $kode = Artisan::call('iksan:backup-proyek');
            $keluaran = trim(Artisan::output());

            if ($kode !== 0) {
                $this->galat = $keluaran !== '' ? $keluaran : 'Project backup failed.';
                $this->pesan = null;

                return;
            }

            $this->pesan = $keluaran !== '' ? $keluaran : 'Project backup created.';
        } catch (Throwable $e) {
            $this->galat = __('site.msg.cadangan.gagal', ['pesan' => Galat::denganKode($e)]);

            CatatanAktivitas::catat('backup.gagal', [
                'sebab' => $e->getMessage(),
                'dari' => 'panel',
                'jenis' => 'proyek',
            ]);
        } finally {
            $this->sedangJalan = false;
        }
    }

    /** Muat ulang daftar cadangan dari disk. */
    public function segarkan(): void
    {
        $this->galat = null;
        $this->pesan = null;
    }

    /**
     * URL bertanda tangan untuk mengunduh satu cadangan.
     *
     * Berumur 15 menit, dibuat saat halaman dirender — bukan disimpan. Tautan
     * yang tersalin ke tempat lain (catatan, pesan) kedaluwarsa sendiri, dan
     * berkas yang memuat seluruh basis data tidak punya alamat permanen yang
     * bisa ditebak.
     */
    public function urlUnduh(string $nama): ?string
    {
        $folder = storage_path('app/backup');
        $jalur = $folder.DIRECTORY_SEPARATOR.basename($nama);

        if (! is_file($jalur)) {
            return null;
        }

        return URL::temporarySignedRoute(
            'admin.backup.download',
            now()->addMinutes(15),
            ['berkas' => basename($nama)],
        );
    }

    /**
     * Daftar cadangan yang ada di disk, terbaru lebih dulu.
     *
     * Ukuran dan waktu dibaca dari berkas, bukan dari catatan aktivitas:
     * catatan mengatakan apa yang terjadi, sedangkan berkas adalah yang
     * benar-benar ada. Yang kedua yang menentukan saat memulihkan.
     *
     * @return array<int, array{nama: string, ukuran: int, waktu: int, sah: bool}>
     */
    public function daftar(): array
    {
        $folder = storage_path('app/backup');

        if (! is_dir($folder)) {
            return [];
        }

        $berkas = array_values(array_unique(array_merge(
            glob($folder.DIRECTORY_SEPARATOR.'iksan-*.sqlite') ?: [],
            glob($folder.DIRECTORY_SEPARATOR.'iksan-*.sql') ?: [],
        )));

        usort($berkas, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        $hasil = [];

        foreach ($berkas as $satu) {
            $ukuran = (int) @filesize($satu);

            $hasil[] = [
                'nama' => basename($satu),
                'ukuran' => $ukuran,
                'waktu' => (int) @filemtime($satu),
                'sah' => PencadangBasisData::sah($satu),
            ];
        }

        return $hasil;
    }

    /**
     * Daftar arsip backup penuh proyek (zip), terbaru lebih dulu.
     *
     * @return array<int, array{nama: string, ukuran: int, waktu: int}>
     */
    public function daftarProyek(): array
    {
        $folder = storage_path('app/backup');
        $berkas = glob($folder.DIRECTORY_SEPARATOR.'iksan-proyek-*.zip') ?: [];

        usort($berkas, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return array_map(fn (string $satu): array => [
            'nama' => basename($satu),
            'ukuran' => (int) @filesize($satu),
            'waktu' => (int) @filemtime($satu),
        ], $berkas);
    }

    public function render(): View
    {
        return view('livewire.admin.cadangan', [
            'cadangan' => $this->daftar(),
            'proyek' => $this->daftarProyek(),
            'folder' => storage_path('app/backup'),
            'sisaDiskMb' => (int) floor(@disk_free_space(storage_path('app/backup')) / 1024 / 1024),
            'ukuranDb' => PencadangBasisData::ukuranByte(),
        ])->layout('layouts.admin', [
            'judul' => __('site.admin.cadangan.judul'),
            'bagian' => __('site.admin.nav.sistem'),
        ]);
    }
}
