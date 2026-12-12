# RAB Proyek Website Ipunk Exhaust

**Disusun:** 26 November 2026  
**Basis:** kode dan fitur yang ada di repository ini  
**Lokasi acuan biaya:** Purbalingga, Jawa Tengah  
**Mata uang:** Rupiah (IDR)  
**Status:** estimasi untuk penentuan harga jual, bukan invoice final

---

## 1. Ringkasan

Proyek ini bukan website company profile biasa. Ini adalah **toko online custom + panel admin operasional** dengan:

- 18 route publik utama,
- 20 modul/route admin,
- 45 komponen Livewire,
- 26 model, 46 migrasi, 89 view Blade,
- sekitar 26.000 baris PHP, 13.000 baris Blade, dan 4.000 baris CSS/JS,
- pembayaran manual + PayPal, verifikasi bukti transfer,
- stok, varian, kupon, ongkir, pesanan, invoice, label, laporan,
- keamanan panel, 2FA, rate limit, enkripsi kredensial, backup,
- SEO/GEO, PWA, notifikasi email/WhatsApp/push, dan optimasi gambar WebP.

Karena itu, harga pembanding yang tepat bukan paket company profile Purbalingga Rp 1,5–7 juta, melainkan **proyek e-commerce custom**.

### Rekomendasi harga

| Skenario | Scope | Harga estimasi (belum PPN) |
|---|---|---:|
| Hemat / MVP+ | Fitur inti, tanpa fitur lanjutan dan hardening penuh | **Rp 29–31 juta** |
| **Standar / sesuai proyek saat ini** | **Seluruh fitur utama, deploy, dokumentasi, garansi 30 hari** | **Rp 39–42 juta** |
| Profesional | Standar + automated test, security review, garansi 90 hari, training | **Rp 53–58 juta** |

**Angka penawaran yang disarankan untuk scope saat ini: Rp 39.900.000**  
Ruang negosiasi sehat: **Rp 35–45 juta**, selama scope tidak ditambah.

---

## 2. Hasil Scan Proyek

### 2.1 Skala teknis

| Komponen | Jumlah |
|---|---:|
| Route total | 72 |
| Route publik kanonis | 18 |
| Route/modul admin | 20 |
| Komponen Livewire | 45 |
| Model Eloquent | 26 |
| Migrasi database | 46 |
| View Blade | 89 |
| Baris PHP (`app`) | ±26.000 |
| Baris Blade | ±12.900 |
| Baris CSS/JS | ±4.000 |
| Automated test | 0 (QA masih manual) |

### 2.2 Halaman publik

| Halaman | Fitur utama |
|---|---|
| Beranda `/` | Hero slider desktop/mobile, katalog unggulan, tentang, galeri, proses, layanan, kunjungan, FAQ, WhatsApp, cookie consent |
| Katalog `/products` | Pencarian, filter kategori/harga, urutan, pagination, suka produk, tambah cepat ke keranjang |
| Kategori `/categories/{slug}` | Daftar produk per kategori, filter, pagination |
| Detail produk `/products/{slug}` | Galeri swipe + zoom, varian, stok, jumlah, tambah keranjang/beli sekarang, suka, share WhatsApp, deskripsi, spesifikasi, info, produk terkait, bar beli mobile |
| Keranjang `/cart` | Ubah jumlah, hapus, kupon, catatan, ringkasan ongkir/pajak/diskon |
| Checkout `/checkout` | Alamat, zona pengiriman, kurir, ongkir internasional, pajak, pembayaran manual/PayPal, validasi, honeypot, rate limit |
| Sukses pesanan | Ringkasan pesanan, instruksi pembayaran, nomor pesanan |
| Unggah bukti `/orders/{ulid}/pay` | Upload JPG/PNG/WebP/PDF, kompresi gambar, validasi isi berkas, rate limit |
| PayPal return/start/webhook | Pembuatan pembayaran, kembali dari PayPal, webhook status |
| Lacak `/track` | Lacak nomor pesanan + email, status, riwayat |
| Tentang `/about` | Profil, proses, layanan, statistik, CTA |
| Kontak `/contact` | Form kontak, WhatsApp, email, telepon, jam, alamat, peta |
| Halaman statis `/pages/{slug}` | Kebijakan privasi dan syarat ketentuan |
| Utility | `sitemap.xml`, `robots.txt`, `llms.txt`, halaman error 404/419/429/500/503, PWA offline, tema terang/gelap |

### 2.3 Alur pelanggan

1. Jelajah katalog/kategori/pencarian.
2. Buka detail produk, pilih varian dan jumlah.
3. Tambah ke keranjang atau beli sekarang.
4. Terapkan kupon, isi catatan.
5. Checkout: alamat, zona pengiriman, kurir, pajak.
6. Pilih transfer manual atau PayPal.
7. Pesanan dibuat dan stok ditahan.
8. Transfer manual: unggah bukti; admin verifikasi.
9. PayPal: bayar dan kembali/webhook.
10. Pesanan diproses, dikirim, selesai; stok berkurang.
11. Pelacakan pesanan dan riwayat status.

### 2.4 Modul admin

| Modul | Fungsi |
|---|---|
| Dashboard | Ringkasan penjualan, pesanan, stok, keranjang, performa |
| Produk | CRUD, varian, stok, harga, media, gambar utama, urutan, publikasi, bulk action |
| Kategori | CRUD, urutan, status, pemindahan produk |
| Pesanan | Daftar, detail, status, pembayaran, pengiriman, invoice, resi, surat jalan, cetak massal |
| Pembayaran | Verifikasi/tolak bukti transfer lewat URL bertanda tangan |
| Pelanggan | Daftar pembeli dan riwayat |
| Kupon | Persentase, nominal, gratis ongkir, batas pemakaian |
| Kurir | Data ekspedisi aktif |
| Pesan kontak | Kotak masuk dan tindak lanjut |
| Pengguna & peran | Super Admin/Admin, blokir, reset, 2FA |
| Pengaturan situs | Identitas, logo, favicon, kontak, pembayaran, ongkir, pajak, notifikasi |
| Keamanan | Log keamanan, blokir IP, percobaan login |
| Backup | Daftar dan unduh cadangan |
| Keranjang terbuka | Keranjang aktif yang berpotensi ditinggalkan |
| Notifikasi | Lonceng notifikasi, push perangkat |
| Laporan penjualan | Ekspor CSV dan PDF |
| Hero | Builder slide, gambar desktop/mobile, fokus, jadwal, urutan |
| FAQ | CRUD dan urutan |
| KOL | Data kolaborator/afiliasi |
| Mode pemeliharaan | Halaman 503 dengan pesan dari panel |

### 2.5 Platform, keamanan, dan operasional

- Autentikasi panel, peran, 2FA, rate limit login.
- Enkripsi kredensial sensitif dan payload pembayaran.
- CSP nonce, security headers, signed URL bukti pembayaran.
- Validasi unggahan berdasarkan isi berkas.
- Penahanan stok, pelepasan stok saat batal, pengurangan saat selesai.
- Harga USD dikunci di database, tidak menunggu API kurs saat render.
- Queue untuk email, WhatsApp, push, dan pemrosesan gambar.
- Konversi gambar ke WebP, beberapa ukuran, kompresi di browser.
- Cache katalog, sitemap, llms.txt, JSON-LD, OG metadata.
- PWA, service worker, halaman offline.
- Backup, activity log, dokumentasi produksi, load-balancing notes.

---

## 3. Asumsi Penyusunan RAB

1. Scope = fitur yang **sudah ada** di repository, bukan penambahan fitur baru.
2. Harga dihitung sebagai **jasa pembuatan custom**, bukan harga tema/template.
3. Rate tenaga kerja disesuaikan pasar Purbalingga, bukan rate agency Jakarta.
4. RAB belum termasuk PPN. Jika penjual PKP, tambahkan sesuai tarif berlaku.
5. Domain, hosting, SMTP, payment gateway, dan biaya pihak ketiga dihitung terpisah atau dibatasi 1 tahun pertama.
6. Tidak termasuk foto produk, copywriting, dan review legal.
7. Tidak ada automated test di repo; QA dihitung manual. Skenario Profesional menambahkan automated test dan security review.
8. Asumsi kurs tidak dipakai untuk harga produk karena database sudah menyimpan `base_price` dalam Rupiah dan `base_price_usd` terkunci.

---

## 4. RAB Detail — Skenario Standar (68 hari kerja)

Rate ini adalah **tarif jual harian ter-load** (tenaga kerja + desain/QA/PM + tools + risiko), bukan gaji karyawan mentah.

| No | Komponen pekerjaan | Hari | Rate/hari | Jumlah |
|---:|---|---:|---:|---:|
| 1 | Discovery, user flow, PRD, skema database, manajemen proyek | 4 | Rp 450.000 | Rp 1.800.000 |
| 2 | UI/UX: design system, halaman publik, komponen admin, responsive, aksesibilitas | 8 | Rp 450.000 | Rp 3.600.000 |
| 3 | Fondasi backend: Laravel, auth/peran/2FA, pengaturan, keamanan, backup | 6 | Rp 550.000 | Rp 3.300.000 |
| 4 | Storefront: beranda, katalog, pencarian, kategori, detail produk, galeri/zoom, suka | 10 | Rp 550.000 | Rp 5.500.000 |
| 5 | Commerce: keranjang, kupon, checkout, ongkir, pajak, stok, transfer manual, PayPal, pesanan, lacak, invoice | 12 | Rp 550.000 | Rp 6.600.000 |
| 6 | Panel admin: 20 modul, CRUD, media, order, laporan, pengaturan, keamanan | 15 | Rp 550.000 | Rp 8.250.000 |
| 7 | Integrasi: queue, email/WhatsApp/push, WebP, PWA, SEO/GEO | 5 | Rp 500.000 | Rp 2.500.000 |
| 8 | QA: klik-through, responsive, aksesibilitas, performa, keamanan dasar | 5 | Rp 400.000 | Rp 2.000.000 |
| 9 | Deployment, dokumentasi, training, garansi 30 hari | 3 | Rp 450.000 | Rp 1.350.000 |
|  | **Subtotal tenaga kerja** | **68** |  | **Rp 34.900.000** |
|  | Kontingensi 10% |  |  | Rp 3.490.000 |
|  | Domain + hosting + SSL + backup tahun pertama |  |  | Rp 1.500.000 |
|  | **Total standar (belum PPN)** |  |  | **Rp 39.890.000** |

Dibulatkan menjadi **Rp 39.900.000**.

### Rincian lingkup yang membuat harga ini masuk akal

- 18 route publik dan 20 modul admin, bukan 5 halaman company profile.
- Ada transaksi uang: checkout, stok, pembayaran manual, PayPal, verifikasi bukti.
- Ada panel operasional harian: pesanan, pengiriman, invoice, laporan.
- Ada keamanan: 2FA, rate limit, enkripsi, signed URL, CSP.
- Ada optimasi: WebP, queue, cache, PWA, SEO/GEO.

---

## 5. Skenario Harga

| Skenario | Hari | Scope | Estimasi harga |
|---|---:|---|---:|
| Hemat / MVP+ | 50 | Katalog, keranjang, checkout, transfer manual, admin inti; tanpa PayPal/PWA/push/2FA lengkap/report lengkap | **Rp 29–31 juta** |
| **Standar** | **68** | **Seluruh fitur utama seperti proyek sekarang** | **Rp 39–42 juta** |
| Profesional | 90 | Standar + automated test, security review, garansi 90 hari, training tambahan | **Rp 53–58 juta** |

Angka tersebut belum termasuk PPN. Jika klien hanya punya budget Rp 20–25 juta, jangan memaksakan scope penuh; potong fitur ke paket Hemat atau jual bertahap.

---

## 6. Benchmark Harga Website Purbalingga

| Penyedia / sumber | Kisaran harga | Catatan |
|---|---:|---|
| Arrazy Inovasi | Rp 2,5 jt / 4,5 jt / 7 jt | Landing page, katalog, enterprise |
| JasaPembuatAplikasi.com | Rp 1,5 jt / 3,5 jt / 7,5 jt+ | Paket UMKM, e-commerce sederhana |
| iWebs.id | Mulai Rp 150 ribu | Entry-level/outlier, tidak sebanding dengan sistem custom |
| Webhandal | Paket commerce Rp 5,99 jt; custom >Rp 20 jt | Toko online |
| BikinWebsiteJogja | Rp 8 jt / 15 jt / 30 jt | Laravel + frontend modern |
| Idnasirasira | Mulai Rp 15 jt | E-commerce custom |
| Colabs | E-commerce Rp 30–100 jt | Agency/profesional |
| Maintenance pasar | Rp 250 ribu–5 jt/bulan | Tergantung kompleksitas |

**Interpretasi:** harga lokal Purbalingga untuk company profile/toko online sederhana berada di **Rp 1,5–7,5 juta**, sedangkan proyek kompleks bisa **Rp 7,5–20 juta**. Proyek ini berada di atas paket tersebut karena memiliki panel admin besar, pembayaran, keamanan, PWA, SEO, dan alur operasional.

Dengan rate lokal yang sudah disesuaikan, harga **Rp 39,9 juta** masih di bawah agency nasional (Rp 30–100 juta) dan di atas paket template lokal. Itu posisi yang wajar untuk **custom system**, bukan template.

---

## 7. Anchor Harga Produk

Data katalog saat ini:

| Metric | Nilai |
|---|---:|
| Produk | 8 |
| Harga terendah | Rp 7.200.000 |
| Harga tertinggi | Rp 12.320.000 |
| Harga rata-rata | Rp 9.240.000 |
| Nilai katalog (8 produk) | Rp 73.920.000 |

Website standar Rp 39,9 juta setara dengan **4,3 unit produk rata-rata** (nilai penjualan, bukan laba).

Jika asumsi margin kotor 25–30%:

- Laba kotor per unit rata-rata: Rp 2,31–2,77 juta.
- Break-even website: sekitar **14–17 unit**.
- Jika terjual 2 unit/bulan: sekitar **7–9 bulan**.
- Jika terjual 1 unit/bulan: sekitar **14–17 bulan**.

Ini hanya sanity check. Margin dan volume sebenarnya harus diisi pemilik toko.

---

## 8. Biaya Operasional

| Komponen | Estimasi |
|---|---:|
| Domain .com | Rp 150–250 ribu/tahun |
| Hosting/VPS Laravel | Rp 600 ribu–2,4 juta/tahun |
| Hosting managed | Rp 3–6 juta/tahun |
| Backup tambahan | Rp 300 ribu–1,2 juta/tahun |
| SMTP/email transaksional | Rp 0–600 ribu/tahun |
| SSL | Gratis (Let's Encrypt) |
| Payment gateway | Biaya per transaksi; transfer manual gratis |
| Maintenance | Rp 750 ribu–1,5 juta/bulan untuk scope standar |

Maintenance tahunan yang wajar: **Rp 6–9 juta/tahun** (sekitar 15–20% biaya build), termasuk update keamanan, backup monitoring, dan perubahan kecil. Fitur baru dihitung terpisah.

---

## 9. Rekomendasi Harga dan Termin

### Harga

- **Floor** untuk scope penuh: **Rp 35 juta** (jangan di bawah ini jika tetap mengerjakan seluruh scope).
- **Rekomendasi penawaran:** **Rp 39,9 juta**.
- **Premium/handover profesional:** **Rp 53–58 juta**.
- **Maintenance:** **Rp 750 ribu–1,5 juta/bulan** atau kontrak tahunan Rp 6–9 juta.

### Termin pembayaran

| Tahap | Porsi |
|---|---:|
| DP saat kontrak | 30% |
| Setelah storefront + admin inti selesai | 40% |
| Setelah UAT dan launch | 30% |

Source code dan akses produksi diserahkan setelah pelunasan. Garansi standar 30 hari untuk bug, bukan penambahan fitur.

---

## 10. Tidak Termasuk

- PPN dan pajak lain.
- Domain/hosting setelah tahun pertama.
- Biaya transaksi PayPal/payment gateway.
- Foto produk, video, copywriting, dan terjemahan konten baru.
- Review legal/privacy policy oleh ahli hukum.
- Migrasi data dari website lama.
- Integrasi baru seperti Midtrans, Xendit, RajaOngkir API, WhatsApp Business API, atau marketplace.
- Perangkat keras, langganan pihak ketiga, dan biaya perjalanan onsite.
- Fitur baru di luar repository saat ini.

---

## 11. Referensi Pasar

- Arrazy Inovasi — paket website Purbalingga: <https://arrazyinovasi.com/jasa-website-purbalingga>
- JasaPembuatAplikasi — paket Purbalingga: <https://www.jasapembuataplikasi.com/p/jasa-pembuatan-website-purbalingga.html?m=1>
- iWebs.id — paket Karangjambu/Purbalingga: <https://iwebs.id/jasa-buat-web-di-karangjambu-kab-purbalingga/>
- Webhandal — simulasi harga website: <https://webhandal.com/simulasi-harga/>
- BikinWebsiteJogja — paket e-commerce: <https://www.bikinwebsitejogja.com/produk/e-commerce-platform>
- Idnasirasira — e-commerce custom: <https://idnasirasira.com/layanan/jasa-pembuatan-website-toko-online>
- Colabs — biaya website profesional Indonesia: <https://www.colabs.id/id/articles/biaya-pembuatan-website-profesional-indonesia-2025>
- Lowongan web developer Purbalingga — Rp 1,5–2,5 juta/bulan: <https://employer.kubu.id/website/loker-free/OTQ4Mg==>
- Lowongan web developer Purbalingga/Purwokerto — Rp 1–2 juta/bulan: <https://glints.com/id/opportunities/jobs/web-developer-purbalingga-purwokerto/fb05f293-437a-4b2c-ab72-94b98bcd17c9>
- Tarif freelance developer Indonesia: <https://baodev.studio/id/blog/tarif-developer-freelance-per-jam/>
- Biaya maintenance website: <https://sevenlight.id/artikel/biaya-jasa-maintenance-website-bulanan-berapa-yang-wajarnya-dan-cara-memilihnya>
