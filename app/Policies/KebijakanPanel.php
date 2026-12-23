<?php

namespace App\Policies;

use App\Models\User;

/**
 * Kebijakan otorisasi panel (checklist F10-01).
 *
 * Middleware PastikanAdmin sudah menjaga rutenya: peran Pelanggan tidak dapat
 * menyentuh /admin sama sekali. Yang belum diatur adalah pembedaan antara Admin
 * dan Super Admin pada tindakan tertentu.
 *
 * Pembedaannya satu saja dan disengaja: tindakan yang dapat mengubah siapa yang
 * boleh masuk, atau mengubah identitas toko, hanya untuk Super Admin. Sisanya —
 * mengelola produk, memproses pesanan, menjawab pesan — terbuka bagi Admin,
 * karena itu pekerjaan harian dan membatasinya hanya memperlambat tanpa menambah
 * keamanan.
 *
 * Yang masuk kategori terbatas:
 *
 *   - mengubah pengaturan situs: memuat kredensial pembayaran dan kunci API
 *   - membuka blokir alamat: kebalikan dari pemblokiran, dan menyalahgunakannya
 *     berarti mematikan perlindungan brute force
 *   - mengelola akun panel: menaikkan peran orang lain
 *
 * Setiap pemeriksaan tetap dilakukan di server lewat authorize(). Menyembunyikan
 * tombolnya saja tidak cukup: permintaan Livewire dapat dikirim langsung tanpa
 * melewati antarmuka.
 */
class KebijakanPanel
{
    /** Melihat daftar apa pun di panel: semua pengguna panel. */
    public function lihat(User $user): bool
    {
        return $user->role->bisaMasukPanel();
    }

    /**
     * Mengelola isi katalog dan pesanan.
     *
     * Terbuka bagi semua peran panel; Sales menjalankan pesanan & pelanggan,
     * Admin mengelola katalog & konten, Super Admin mengelola semuanya.
     */
    public function kelola(User $user): bool
    {
        return $user->role->bisaMasukPanel();
    }

    /** Memproses pesanan, pelanggan, dan pesan: pemegang izin "sales". */
    public function kelolaSales(User $user): bool
    {
        return $user->role->punya('sales');
    }

    /** Mengelola produk, kategori, kupon, dan kurir: Admin & Super Admin. */
    public function kelolaKatalog(User $user): bool
    {
        return $user->role->punya('katalog');
    }

    /** Mengelola konten situs (hero, galeri, FAQ): Admin & Super Admin. */
    public function kelolaKonten(User $user): bool
    {
        return $user->role->punya('konten');
    }

    /** Mengubah pengaturan situs, termasuk kredensial pembayaran. */
    public function aturSitus(User $user): bool
    {
        return $user->role->punya('situs');
    }

    /** Membuka blokir alamat yang dipasang otomatis. */
    public function bukaBlokir(User $user): bool
    {
        return $user->role->punya('blokir');
    }

    /** Mengubah peran, memblokir, atau menghapus akun panel. */
    public function kelolaAkun(User $user): bool
    {
        return $user->role->punya('akun');
    }

    /**
     * Menghapus data yang menempel pada catatan uang.
     *
     * Baris pesanan menyimpan snapshot nama produk, varian, SKU, harga, dan
     * berat. Karena itu produk boleh dihapus tanpa menghilangkan keterangan
     * riwayat pesanan; foreign key produk disetel NULL oleh database.
     */
    public function hapus(User $user): bool
    {
        return $user->role->bisaMasukPanel();
    }

    /**
     * Menghapus data permanen dari panel (pesanan, keranjang, pelanggan, log
     * email). Hanya Super Admin, bukan peran kustom yang kebetulan memegang
     * izin serupa: penghapusan tidak dapat dibatalkan dan ikut memengaruhi
     * stok, riwayat penjualan, dan akun pembeli.
     */
    public function hapusData(User $user): bool
    {
        return $user->superAdmin();
    }

    /** Peran yang boleh melakukan tindakan terbatas, untuk dipakai di antarmuka. */
    public static function bolehAturSitus(?User $user): bool
    {
        return $user !== null && $user->role->punya('situs');
    }
}
