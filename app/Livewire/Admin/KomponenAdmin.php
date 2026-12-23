<?php

namespace App\Livewire\Admin;

use App\Enums\TipeKejadianKeamanan;
use App\Models\User;
use App\Support\Keamanan;
use App\Support\SesiAdmin;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * Dasar seluruh komponen panel admin.
 *
 * KENAPA INI ADA. Middleware `auth` dan `PastikanAdmin` hanya berjalan saat
 * HALAMAN pertama dimuat. Setelah halaman hidup, setiap tombol mengirim
 * permintaannya ke /livewire/update — rute milik Livewire sendiri, yang hanya
 * memakai grup `web`. Middleware rute asal tidak ikut.
 *
 * Akibatnya, method publik apa pun pada komponen admin dapat dipanggil oleh
 * siapa saja yang memegang sidik komponen itu. Sebelum kelas ini ada, seorang
 * PELANGGAN dapat memanggil `hapus()` pada ProdukDaftar dan produknya benar-
 * benar terhapus — terbukti di OtorisasiAksiAdminTest, bukan dugaan.
 *
 * CARA KERJANYA: Livewire memanggil `boot()` pada SETIAP siklus permintaan
 * komponen, termasuk /livewire/update, dan sebelum mount() maupun method
 * aksinya. Karena itu penjagaan ditaruh di sana — bukan di mount(), yang
 * bertabrakan dengan mount($ulid) milik komponen yang memuat model.
 *
 * Yang diperiksa di sini adalah syarat minimum: pemanggilnya pengguna panel
 * yang masih aktif. Pembedaan Admin dan Super Admin tetap milik KebijakanPanel
 * dan dipanggil lewat authorize() di dalam method yang membutuhkannya —
 * menaruhnya di sini akan menutup pekerjaan harian Admin biasa.
 */
abstract class KomponenAdmin extends Component
{
    /**
     * Izin panel yang wajib dimiliki untuk komponen ini.
     *
     * Diperiksa di boot(), jadi berlaku untuk permintaan halaman maupun
     * /livewire/update. Route `can()` hanya berjalan saat halaman pertama
     * dimuat; tanpa peta ini, pengguna yang perannya dicabut di tengah sesi
     * masih dapat menjalankan aksi dari komponen yang sudah terbuka.
     */
    private const IZIN_PER_KOMPONEN = [
        ProdukDaftar::class => 'katalog',
        ProdukForm::class => 'katalog',
        Kategori::class => 'katalog',
        Kupon::class => 'katalog',
        Kurir::class => 'katalog',
        HeroBuilder::class => 'konten',
        HeroSunting::class => 'konten',
        GaleriPanel::class => 'konten',
        FaqPanel::class => 'konten',
        PengaturanSitus::class => 'situs',
        CadanganPanel::class => 'situs',
        EmailBlast::class => 'situs',
        KeamananPanel::class => 'blokir',
        PenggunaPeran::class => 'akun',
        PesananDaftar::class => 'sales',
        PesananDetail::class => 'sales',
        KeranjangTerbuka::class => 'sales',
        Pelanggan::class => 'sales',
        PesanKontak::class => 'sales',
        LogEmail::class => 'situs',
        KolPerforma::class => 'sales',
    ];

    /*
    | Konfirmasi password untuk tindakan hapus.
    |
    | Setiap penghapusan data dari panel harus melewati dialog password lebih
    | dulu. Metode hapus tetap memanggil wajibKonfirmasiHapus() di baris
    | pertama, sehingga permintaan /livewire/update langsung ke metode hapus
    | (tanpa dialog) ditolak 403 — bukan hanya dialognya disembunyikan.
    */

    /** Aksi hapus yang sedang menunggu password: ['metode', 'argumen', 'pesan']. */
    public ?array $hapusTertunda = null;

    public string $passwordKonfirmasi = '';

    /** Hanya benar di dalam permintaan yang sama dengan konfirmasiHapus(). */
    protected bool $hapusTerverifikasi = false;

    public function mintaKonfirmasiHapus(string $metode, array $argumen = [], string $pesan = ''): void
    {
        $this->resetErrorBag('passwordKonfirmasi');

        $this->passwordKonfirmasi = '';

        if (! preg_match('/^(hapus|bersihkan)/', $metode) || ! method_exists($this, $metode)) {
            abort(404);
        }

        if (! (new \ReflectionMethod($this, $metode))->isPublic()) {
            abort(404);
        }

        $this->hapusTertunda = [
            'metode' => $metode,
            'argumen' => array_values($argumen),
            'pesan' => $pesan !== '' ? $pesan : 'Delete this data? This cannot be undone.',
        ];

        // Kunci scroll halaman belakang selama dialog terbuka (lihat admin.js).
        $this->dispatch('kunci-scroll-modal');
    }

    public function batalKonfirmasiHapus(): void
    {
        $this->hapusTertunda = null;
        $this->passwordKonfirmasi = '';
        $this->resetErrorBag('passwordKonfirmasi');

        $this->dispatch('lepas-scroll-modal');
    }

    public function konfirmasiHapus(): void
    {
        if ($this->hapusTertunda === null) {
            return;
        }

        $pengguna = auth()->user();
        $password = $this->passwordKonfirmasi;

        if (! $pengguna instanceof User
            || $password === ''
            || ! Hash::check($password, (string) $pengguna->getAuthPassword())) {
            $this->passwordKonfirmasi = '';
            $this->addError('passwordKonfirmasi', 'Incorrect password. Nothing was deleted.');

            return;
        }

        $metode = (string) ($this->hapusTertunda['metode'] ?? '');
        $argumen = (array) ($this->hapusTertunda['argumen'] ?? []);

        $this->hapusTertunda = null;
        $this->passwordKonfirmasi = '';
        $this->resetErrorBag('passwordKonfirmasi');

        $this->dispatch('lepas-scroll-modal');

        if (! preg_match('/^(hapus|bersihkan)/', $metode) || ! method_exists($this, $metode)) {
            abort(404);
        }

        // Petakan argumen posisional ke nama parameter metode supaya container
        // dapat menyuntikkan dependensi sisanya (mis. layanan HapusPesanan).
        $terikat = [];
        $parameter = (new \ReflectionMethod($this, $metode))->getParameters();

        foreach ($argumen as $i => $nilai) {
            if (isset($parameter[$i])) {
                $terikat[$parameter[$i]->getName()] = $nilai;
            }
        }

        $this->hapusTerverifikasi = true;

        try {
            app()->call([$this, $metode], $terikat);
        } finally {
            $this->hapusTerverifikasi = false;
        }
    }

    /**
     * Tolak metode hapus yang dipanggil tanpa konfirmasi password.
     *
     * Dipanggil di baris pertama setiap metode hapus/bersihkan yang menghapus
     * data tersimpan. Status hanya hidup di memori satu permintaan, jadi tidak
     * dapat dibawa ke permintaan berikutnya.
     */
    protected function wajibKonfirmasiHapus(): void
    {
        if (! $this->hapusTerverifikasi) {
            abort(403, 'Password confirmation is required to delete data.');
        }
    }

    public function boot(): void
    {
        $this->pastikanPenggunaPanel();
        $this->pastikanIzinKomponen();
        $this->pastikanSesiBelumKedaluwarsa();
    }

    /** Tolak permintaan ke komponen yang izin panelnya tidak dimiliki pengguna. */
    protected function pastikanIzinKomponen(): void
    {
        $izin = self::IZIN_PER_KOMPONEN[static::class] ?? null;

        if ($izin === null) {
            return;
        }

        $pengguna = auth()->user();

        if (! $pengguna instanceof User || ! $pengguna->role->punya($izin)) {
            abort(403, __('site.msg.akses.bukan_admin'));
        }
    }

    /**
     * Umur sesi juga berlaku untuk aksi Livewire.
     *
     * Middleware PastikanAdmin tidak berjalan pada /livewire/update, jadi
     * tanpa pemeriksaan ini panel yang dibiarkan terbuka dapat terus dipakai
     * setelah waktu tunggunya habis.
     */
    protected function pastikanSesiBelumKedaluwarsa(): void
    {
        // Permintaan /livewire/update selalu lewat grup `web` dan punya sesi.
        // Pemeriksaan ini dilewati hanya pada pemanggilan tanpa HTTP — misalnya
        // Livewire::test() yang tidak memasang session store.
        if (! request()->hasSession()) {
            return;
        }

        $sesi = request()->session();

        if (! SesiAdmin::kedaluwarsa($sesi)) {
            SesiAdmin::sentuh($sesi);

            return;
        }

        auth()->logout();
        $sesi->invalidate();
        $sesi->regenerateToken();

        throw new HttpResponseException(
            redirect()->guest(route('admin.login'))->with('galat', 'Your session has ended. Please sign in again.')
        );
    }

    /**
     * Syarat minimum untuk menyentuh panel sama sekali.
     *
     * Aman dipanggil berulang; komponen yang butuh pemeriksaan lebih ketat
     * memanggilnya lagi di method yang bersangkutan.
     */
    protected function pastikanPenggunaPanel(): void
    {
        $pengguna = auth()->user();

        if (! $pengguna instanceof User) {
            abort(403, __('site.msg.akses.harus_masuk'));
        }

        $peran = $pengguna->role;

        if (! $peran->bisaMasukPanel()) {
            Keamanan::catat(
                TipeKejadianKeamanan::AksesTidakSah,
                request(),
                $pengguna->email,
                $pengguna->id,
                'Pelanggan mencoba menjalankan aksi panel lewat Livewire',
            );

            abort(403, __('site.msg.akses.bukan_admin'));
        }

        if ($pengguna->is_blocked) {
            abort(403, __('site.msg.akses.akun_diblokir'));
        }
    }
}
