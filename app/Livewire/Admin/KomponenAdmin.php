<?php

namespace App\Livewire\Admin;

use App\Enums\TipeKejadianKeamanan;
use App\Models\User;
use App\Support\Keamanan;
use App\Support\SesiAdmin;
use Illuminate\Http\Exceptions\HttpResponseException;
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
        LogEmail::class => 'sales',
        KolPerforma::class => 'sales',
    ];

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
