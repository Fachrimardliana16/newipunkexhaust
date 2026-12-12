# Ipunk Exhaust

Toko knalpot: katalog, keranjang, pemesanan, pembayaran transfer manual, dan
panel admin. Laravel 12 + Livewire 3 + Tailwind 4.

Spesifikasi lengkap ada di `PRD.md`, `DBSCHEMA.md`, dan `WORKFLOW.md`.
Kemajuan per tugas ada di `CHECKLIST.md`. Untuk produksi dan multi-node, lihat
`docs/load-balancing.md`.

---

## Menjalankan dari nol

### 1. Yang harus ada di mesin

- PHP **8.5 atau lebih baru** dengan ekstensi: `pdo_sqlite`, `sqlite3`,
  `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `intl`, `gd`, `gmp`
- Composer 2
- Node.js 20 atau lebih baru

`fileinfo`, `gd`, dan `gmp` bukan pilihan: `fileinfo` dipakai memeriksa isi
berkas unggahan (bukan sekadar namanya), `gd` membuat empat turunan WebP dari
setiap gambar, dan `gmp` menghitung sidik jari pencarian pada kolom terenkripsi.

Periksa sekali jalan:

```bash
php -m | grep -E "pdo_sqlite|sqlite3|fileinfo|mbstring|openssl|curl|zip|intl|gd|gmp"
```

### 2. Pasang

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
npm install
npm run build
```

Atau seluruh langkah di atas sekaligus:

```bash
composer setup
```

### 3. Nyalakan

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Pekerja antrean harus jalan di jendela terpisah. Notifikasi pesanan
(email dan WhatsApp) dikirim sebagai pekerjaan antrean — tanpa ini, pesanan
tetap masuk tetapi pemberitahuannya tidak pernah terkirim:

```bash
php artisan queue:work
```

### 4. Akun demo

Dibuat oleh `db:seed`, semuanya bersandi `password`:

| Peran | Surel |
| :--- | :--- |
| Super Admin | `admin@ipunkexhaust.test` |
| Admin (staf) | `staff@ipunkexhaust.test` |

Panel admin: `/admin/login`

**Ganti kedua sandi ini sebelum dipakai sungguhan.**

Akun di atas dibuat oleh `db:seed`. Database yang berasal dari seed lama dapat
masih memakai domain `@bitesexhaust.test`; itu bukan alamat yang menjamin akun
ada. Periksa daftar akun di `/admin/pengguna`, atau buat akun panel baru lewat
halaman tersebut. Alamat **email admin** untuk notifikasi pesanan adalah
pengaturan toko di `/admin/pengaturan`, bukan alamat akun login.

Yang membedakan keduanya:

- **Super Admin** — mengubah pengaturan situs (termasuk kredensial pembayaran),
  membuka blokir alamat, dan mengubah peran akun.
- **Admin** — seluruh pekerjaan harian: produk, kategori, pesanan, pelanggan,
  kupon, pesan kontak, verifikasi pembayaran.

Perbedaan ini ditegakkan di server, bukan sekadar menyembunyikan tombol.

---

## Pengaturan penting

Nilai yang sering perlu diubah ada di `/admin/pengaturan`:

- **Rekening tujuan transfer** dan nama pemiliknya
- **Nama dan deskripsi situs**, logo, favicon
- **Mode pembayaran** — `manual` (transfer + unggah bukti), `paypal`,
  atau `both`
- **Ongkir tetap** dan **persen pajak**
- **Nomor WhatsApp** tujuan notifikasi
- **Email admin** — alamat penerima notifikasi pesanan; ini pengaturan toko,
  bukan akun login panel

Kredensial (Client ID/Secret PayPal, sandi SMTP) disimpan **terenkripsi** dan
tidak pernah ditampilkan kembali — hanya bisa ditimpa atau dihapus.

---

## Pembayaran transfer manual

Alurnya:

1. Pembeli checkout, pesanan masuk berstatus `pending` / `unpaid`.
2. Pembeli membuka halaman pesanan dan mengunggah bukti transfer.
   Berkas diperiksa **isinya**, bukan namanya. Batas 3 unggahan per jam.
3. Bukti masuk ke disk privat, tidak dapat diakses lewat URL biasa.
   Admin melihatnya lewat URL bertanda tangan berumur 15 menit, dan sesi admin
   tetap wajib.
4. Admin memverifikasi dari `/admin/pembayaran`.
5. Status pesanan berubah menjadi `paid`.

Verifikasi **tidak menyentuh stok**. Stok baru berkurang saat pesanan
ditandai **Selesai**, dan tahanan stok dilepas bila pesanan dibatalkan.

Ringkasnya:

| Kejadian | Stok fisik | Stok tertahan |
| :--- | :--- | :--- |
| Pesanan dibuat | tetap | **bertambah** |
| Dibayar / diproses / dikirim | tetap | tetap |
| Selesai | **berkurang** | **berkurang** |
| Batal | tetap | **dilepas** |

---

## Catatan pemasangan

**Aset frontend harus dibangun setiap kali blade berubah.** Tailwind 4 hanya
menghasilkan kelas yang benar-benar ada saat build:

```bash
npm run build
```

Tanpa langkah ini kelas baru hilang tanpa pesan galat — halaman tetap terbuka
dengan kode 200, tetapi tampilannya rusak.

**`.htaccess` di `public/` mengatur kompresi dan cache.** Server bawaan PHP
tidak melakukannya. Pada Apache, penyimpanan aset setahun dan kompresi Brotli
langsung aktif. Pada Nginx, aturan yang setara harus ditulis di konfigurasi
situs:

```nginx
gzip on;
gzip_types text/css application/javascript image/svg+xml font/woff2;

location ~* \.(css|js|woff2|webp|svg|ico)$ {
    expires 1y;
    add_header Cache-Control "public, max-age=31536000, immutable";
    add_header Access-Control-Allow-Origin "*";
}

location ~* \.(html|php)$ {
    add_header Cache-Control "no-store, must-revalidate";
}
```

**Penyimpanan berkas.** Media publik disajikan langsung oleh web server/CDN
lewat symlink `public/storage -> storage/app/public`. Jalankan sekali saat
deploy:

```bash
php artisan storage:link
```

Disk `public` memakai `'serve' => false` supaya gambar tidak melewati PHP.
Hanya bila symlink benar-benar tidak mungkin (misalnya volume exFAT), setel
`FILESYSTEM_STORAGE_SERVE=true` sebagai kompromi.

**Cache produksi.** Setelah setiap deploy, build ulang cache konfigurasi,
rute, dan view:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jalankan `php artisan schedule:run` lewat cron setiap menit. Penjadwal juga
menyegarkan kurs dan membersihkan keranjang kedaluwarsa.

**Antrean.** Notifikasi tidak terkirim tanpa `queue:work`. Untuk mencoba cepat
tanpa pekerja, setel `QUEUE_CONNECTION=sync` di `.env`.
