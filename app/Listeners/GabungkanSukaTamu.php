<?php

namespace App\Listeners;

use App\Models\ProductLike;
use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Menyatukan suka tamu dengan akun pada saat masuk.
 *
 * Suka tamu disimpan dengan session_id, suka akun dengan user_id. Begitu
 * pengunjung masuk, halaman membaca user_id — suka yang dibuat sebelum masuk
 * tidak lagi terlihat, dan menyukai produk yang sama sesudahnya membuat baris
 * kedua. Pemindahan ini menutup keduanya.
 *
 * Listener berjalan di dalam SessionGuard::login(), SEBELUM alur masuk
 * memanggil session()->regenerate(). Karena itu session()->getId() masih
 * menunjuk sesi tamu yang barusan dipakai, bukan sesi baru yang kosong.
 *
 * Ditemukan otomatis oleh withEvents() di bootstrap/app.php; tidak perlu
 * didaftarkan di provider.
 */
class GabungkanSukaTamu
{
    public function handle(Login $peristiwa): void
    {
        $pengguna = $peristiwa->user;

        // Panel dan halaman depan memakai model User yang sama. Pemeriksaan
        // ini menjaga listener tetap aman bila suatu hari ada guard lain
        // dengan model yang tidak punya tabel product_likes.
        if (! $pengguna instanceof User) {
            return;
        }

        ProductLike::gabungkanSesi(
            (int) $pengguna->getAuthIdentifier(),
            (string) session()->getId(),
        );
    }
}
