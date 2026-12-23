/* Perilaku panel admin: cetak resi, notifikasi push, hero builder,
   pemotong gambar, dan dropzone unggah. Dimuat HANYA oleh layouts/admin.
   app.js tetap dimuat lebih dulu untuk tema, jebakan fokus, dan penanda
   galat bidang. */

/* ── Cetak resi banyak (panel admin) ───────────────────────────────────
 *
 * Membaca kotak centang [data-cetak-resi] lalu mengarahkan peramban ke rute
 * cetak-resi dengan ULID terpilih. Satu berkas PDF berisi semua label.
 *
 * Sengaja BUKAN komponen Livewire dan bukan Alpine:
 *   - Livewire: setiap centang akan memicu permintaan ke server untuk sesuatu
 *     yang belum perlu dikirim. Yang diperlukan hanya daftar ULID saat tombol
 *     ditekan.
 *   - Alpine: (lihat catatan di pesanan-daftar.blade.php).
 *
 * Navigasi memakai window.location, bukan <form submit>: form di dalam tabel
 * admin bersarang dengan form Livewire dan membinggungkan peramban.
 */
(function () {
    function siapkan() {
        var bilah = document.getElementById('tombol-cetak-banyak');
        var label = document.getElementById('jumlah-terpilih');
        var wadah = document.getElementById('bilah-cetak');

        if (! bilah) return;

        function terpilih() {
            return Array.prototype.filter.call(
                document.querySelectorAll('[data-cetak-resi]'),
                function (k) { return k.checked; },
            );
        }

        function segarkan() {
            var daftar = terpilih();

            if (label) label.textContent = daftar.length + ' dipilih';

            bilah.disabled = daftar.length === 0;
            bilah.textContent = daftar.length > 1
                ? 'Cetak ' + daftar.length + ' resi sekaligus'
                : 'Cetak resi terpilih';

            // Seluruh bilah ikut hilang selama belum ada satu pun centang.
            // Dulu bilahnya selalu tampil dengan tombol mati — itu memakan
            // tempat tetap di halaman untuk sesuatu yang belum bisa dipakai,
            // dan mengundang pertanyaan "kenapa tidak bisa diklik?" padahal
            // jawabannya ada di kalimat sebelahnya.
            //
            // hidden (bukan x-show) dipilih dengan sengaja: blok ini harus
            // tetap bekerja tanpa Alpine, sama seperti tombol cetaknya.
            if (wadah) wadah.hidden = daftar.length === 0;
        }

        document.addEventListener('change', function (e) {
            if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-cetak-resi')) {
                segarkan();
            }
        });

        bilah.addEventListener('click', function () {
            var daftar = terpilih();

            if (daftar.length === 0) return;

            // Batas 100 label sekali cetak (ResiBanyak::BATAS). Diulang di sini
            // supaya admin tahu alasannya sebelum menunggu berkas gagal dibuat.
            if (daftar.length > 100) {
                window.alert('Maksimal 100 label sekali cetak. Kurangi pilihan Anda.');
                return;
            }

            var ulid = daftar
                .map(function (k) { return k.value; })
                .join(',');

            window.location.href = '/admin/pesanan/cetak-resi?ulid=' + encodeURIComponent(ulid);
        });

        segarkan();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', siapkan);
    } else {
        siapkan();
    }

    // Livewire mengganti isi halaman tanpa memuat ulang dokumen: simpul baru
    // harus disiapkan ulang.
    document.addEventListener('livewire:navigated', siapkan);
})();


/* ── Notifikasi push (pendaftaran perangkat) ───────────────────────────
 *
 * Alurnya, dan setiap langkah punya jalan gagal yang harus terlihat admin:
 *
 *   1. Service worker harus sudah terpasang. Di panel ia TIDAK terpasang
 *      otomatis — pendaftaran service worker hanya ada di layout depan
 *      (layouts/front.blade.php). Tanpa service worker, pushManager adalah
 *      undefined dan tombol izin tampak bekerja tanpa menghasilkan apa pun.
 *   2. Izin diminta lewat Notification.requestPermission().
 *   3. subscribe() memakai kunci VAPID publik dari server (data-kunci).
 *   4. Hasilnya dikirim ke Livewire lewat $wire.daftar().
 *
 * Kunci VAPID publik muncul di HTML sebagai atribut data. Itu benar: kunci
 * publik memang untuk dikirim ke peramban; yang rahasia hanya kunci privat
 * yang tetap di server.
 */
(function () {
    function siapkan() {
        var tombol = document.getElementById('tombol-izin-push');
        var pesan = document.getElementById('pesan-izin');

        if (!tombol) return;

        function tulis(teks, baik) {
            if (!pesan) return;
            pesan.textContent = teks;
            pesan.classList.remove('hidden');
            // Warna mengikuti isi yang bertetangga (plate warn-border-ok/warn),
            // bukan kelas baru: panel tidak punya kelas status tersendiri.
            pesan.style.borderLeft = baik ? '2px solid var(--ok)' : '2px solid var(--warn)';
            pesan.style.paddingLeft = '10px';
        }

        // Kunci VAPID publik dikirim sebagai base64url. API peramban minta
        // Uint8Array, dan konversinya bukan Base64 biasa: base64url memakai
        // '-' dan '_' sebagai pengganti '+' dan '/' serta tidak memakai '='.
        function keUint8Array(berkasKunci) {
            var padding = (4 - (berkasKunci.length % 4)) % 4;
            padding = padding === 3 ? 0 : padding;
            var base64 = (berkasKunci + padding === 0 ? berkasKunci : berkasKunci)
                .replace(/-/g, '+')
                .replace(/_/g, '/');
            if (padding) {
                base64 = base64 + '===='.slice(0, padding);
            }

            var mentah = window.atob(base64);
            var keluaran = new Uint8Array(mentah.length);

            for (var i = 0; i < mentah.length; i++) {
                keluaran[i] = mentah.charCodeAt(i);
            }

            return keluaran;
        }

        function ambilWire(el) {
            // Livewire 3 menempelkan helper ke properti $wire pada elemen.
            if (el.$wire) return el.$wire;

            for (var i = 0; i < el.attributes.length; i++) {
                var atribut = el.attributes[i];
                // Nama atribut membawa wire:id — yang dicari adalah komponennya.
                if (atribut.name === 'wire:id') {
                    var kunci = Livewire.find(atribut.value);
                    if (kunci) return kunci;
                }
            }

            return null;
        }

        tombol.addEventListener('click', function () {
            var kunci = tombol.dataset.kunci;
            var wire = ambilWire(tombol);

            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                tulis('This browser does not support push notifications.', false);
                return;
            }

            if (!kunci) {
                tulis('The VAPID keys are not set in the .env file.', false);
                return;
            }

            // Service worker khusus panel: /admin-sw.js dengan scope /admin.
            // Toko depan bukan PWA lagi, jadi panel tidak boleh bergantung pada
            // pendaftaran dari halaman depan.
            //
            // Versi di query string dibaca dari data-attribute <html> yang
            // ditulis layout (lihat App\Support\VersiAset). Alamat yang berubah
            // memaksa peramban memasang SW baru.
            var versiSw = document.documentElement.getAttribute('data-sw-versi') || '';

            navigator.serviceWorker.getRegistration('/admin').then(function (daftar) {
                if (!daftar) {
                    // Belum ada? Daftarkan sekarang.
                    return navigator.serviceWorker.register('/admin-sw.js?v=' + versiSw, { scope: '/admin' });
                }

                return daftar;
            }).then(function (daftar) {
                if (!daftar) {
                    tulis('The service worker is not installed. Reload this page.', false);
                    return null;
                }

                return navigator.serviceWorker.ready.then(function () {
                    return daftar.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: keUint8Array(kunci),
                    });
                });
            }).then(function (langganan) {
                if (!langganan) return;

                var kunci = langganan.toJSON();

                if (!wire) {
                    tulis('The subscription was created in the browser, but the panel did not receive it. Reload and try again.', false);
                    return;
                }

                wire.daftar(
                    kunci.endpoint,
                    kunci.keys.p256dh,
                    kunci.keys.auth,
                    namaPeramban()
                ).then(function () {
                    tulis('This device will receive notifications.', true);
                });
            }).catch(function (galat) {
                // Salam NotFoundError punya arti khusus: izin ditolak, atau
                // service worker tidak menerima push. Yang lain dibiarkan
                // terbaca apa adanya daripada disimpulkan.
                var teks = 'Failed: ' + (galat && galat.message ? galat.message : galat);

                if (galat && galat.name === 'NotAllowedError') {
                    teks = 'Notification permission denied. Enable it in the browser settings for this site.';
                }

                tulis(teks, false);
            });
        });

        function namaPeramban() {
            var ua = navigator.userAgent;

            if (/Firefox/.test(ua)) return 'Firefox';
            if (/Edg/.test(ua)) return 'Edge';
            if (/OPR/.test(ua)) return 'Opera';
            if (/Chrome/.test(ua)) return 'Chrome';
            if (/Safari/.test(ua)) return 'Safari';

            return 'lain';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', siapkan);
    } else {
        siapkan();
    }

    document.addEventListener('livewire:navigated', siapkan);
})();

/* ── Hero builder: seret-lepas urutan slide (panel admin) ──────────────
 *
 * Didaftarkan sebagai Alpine.data(), bukan x-data inline, supaya daftar id
 * ikut sebagai parameter. Dengan begitu urutan yang dikirim ke server adalah
 * urutan yang terlihat, bukan yang mungkin sudah berubah karena pembaruan
 * Livewire lain — tidak perlu membaca ulang DOM.
 *
 * Peringatan yang pernah menimpa halaman ini ("$wire.sunting is not a
 * function") jangan salah tempatkan: itu bukan soal scope x-data. Livewire
 * menyalin wire:click="sunting(N)" menjadi ekspresi Alpine "$wire.sunting(N)",
 * sementara proxy $wire memeriksa PROPERTI data sebelum method. Properti data
 * yang bernama sama dengan method membuat $wire.sunting menjadi angka, bukan
 * fungsi. Karena itu properti di HeroBuilder bernama suntingId.
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('heroUrutan', (wire, ids) => ({
        menyeret: null,
        atas: null,

        taruh(posisi) {
            if (this.menyeret === null || this.menyeret === posisi) return;

            const daftar = ids.slice();
            const dipindah = daftar.splice(this.menyeret, 1)[0];
            daftar.splice(posisi, 0, dipindah);

            wire.terapkanUrutan(daftar);

            this.menyeret = null;
            this.atas = null;
        },
    }));
});


/**
 * Top navbar melayang + hide-on-scroll.
 *
 * Wujud sidebar KIRI sudah dihapus: blueprint redesign memakai bilah mendatar
 * (logo · menu · pencarian · wishlist · keranjang), dan sidebar ikut menutupi
 * hero. Sekarang hanya ada SATU wujud navbar, yaitu bilah di atas.
 *
 * Perilaku gulir:
 *   Y ≤ 50px        bilah tembus pandang di atas hero (belum melayang tegas)
 *   Y > 50px        bilah menjadi melayang: fixed top-0 w-full z-50 + blur
 *   gulir turun     bilah naik keluar (-translate-y-full) agar area baca luas
 *   gulir naik      bilah turun lagi
 *
 * Keadaan ditulis ke <html> supaya CSS tidak perlu membaca posisi gulir:
 *   data-bilah-tampil="1"   bilah sedang melayang
 *   data-gulir-arah         "naik" | "turun" | "netral"
 *
 * Selisih arah dihitung dari Y sebelumnya dengan ambang 6px: gulir 1–2px
 * karena trackpad atau jari yang berhenti tidak boleh membuat bilah berkedip.
 *
 * Tanpa JS: header tetap `sticky` seperti biasa — navigasi tidak pernah hilang.
 */
function pasangNavigasi() {
    const header = document.querySelector('header.race-navbar');
    if (!header) return;

    let yTerakhir = window.scrollY;
    const AMBANG = 30;

    const onScroll = () => {
        const y = window.scrollY;
        const selisih = y - yTerakhir;

        // Apakah sudah lewat puncak
        if (y > AMBANG) {
            header.classList.add('navbar-melayang');
            
            // Scroll ke bawah: sembunyikan navbar
            if (selisih > 5 && y > 100) {
                header.classList.add('navbar-sembunyi');
            } 
            // Scroll ke atas: tampilkan navbar
            else if (selisih < -5) {
                header.classList.remove('navbar-sembunyi');
            }
        } else {
            // Kembali di puncak
            header.classList.remove('navbar-melayang');
            header.classList.remove('navbar-sembunyi');
        }

        yTerakhir = y;
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

document.addEventListener('DOMContentLoaded', pasangNavigasi);
document.addEventListener('livewire:navigated', () => {
    // Livewire mengganti isi halaman tanpa memuat ulang dokumen; keadaan gulir
    // dan tinggi hero bisa berbeda, jadi atributnya dibersihkan lalu dihitung
    // ulang.
    document.documentElement.removeAttribute('data-bilah-tampil');
    pasangNavigasi();
});

/**
 * Angka pada tombol hero (suka & keranjang).
 *
 * Kedua tombol ada di baris atas hero, sementara hitungannya sudah dikerjakan
 * komponen Livewire yang ada:
 *
 *   keranjang  livewire:front.jumlah-keranjang  (ikut `keranjang-berubah`)
 *   suka       livewire:front.suka-produk       (ikut `suka-berubah`)
 *
 * Menyalin angkanya lebih murah daripada membuat komponen baru: satu kueri
 * untuk seluruh halaman, dan perubahan langsung terlihat karena komponen asli
 * sudah menulis ulang angkanya sendiri lalu memicu event.
 *
 * Bila penanda tidak ada (halaman tanpa hero), fungsi ini tidak melakukan
 * apa pun.
 */
function pasangAngkaHero() {
    const angkaKeranjang = document.querySelector('[data-hero-keranjang]');
    const angkaSuka = document.querySelector('[data-hero-suka]');
    const sumberKeranjang = document.querySelector('[data-jumlah-keranjang]');

    const salinKeranjang = () => {
        if (!angkaKeranjang) return;

        const teks = (sumberKeranjang?.textContent || '').replace(/\D/g, '');
        const jumlah = Number(teks || 0);

        angkaKeranjang.textContent = jumlah > 99 ? '99+' : String(jumlah);
        angkaKeranjang.hidden = jumlah === 0;
    };

    // Suka: tombol di hero menampilkan berapa produk yang disukai pengunjung
    // ini. Angkanya TIDAK dihitung ulang dari DOM setiap saat (sebelumnya
    // salah: menghitung `[data-suka-aktif]` mengukur produk yang disukai di
    // halaman ini, bukan seluruh toko). Nilai awalnya dibaca dari penanda
    // `data-jumlah-suka` yang disiapkan Blade, lalu diperbarui lewat event
    // `suka-berubah` yang membawa `detail.disukai`.
    let jumlahSuka = Number(document.querySelector('[data-jumlah-suka]')?.dataset.jumlahSuka || 0);

    const tulisSuka = (jumlah) => {
        if (!angkaSuka) return;
        angkaSuka.textContent = jumlah > 99 ? '99+' : String(jumlah);
        angkaSuka.hidden = jumlah === 0;
    };

    tulisSuka(jumlahSuka);
    salinKeranjang();

    // Komponen Livewire menulis ulang angkanya lewat DOM; mengamati teksnya
    // adalah cara paling sederhana untuk ikut tanpa mengubah komponennya.
    if (sumberKeranjang && 'MutationObserver' in window) {
        new MutationObserver(salinKeranjang).observe(sumberKeranjang, {
            subtree: true,
            childList: true,
            characterData: true,
        });
    }

    window.addEventListener('keranjang-berubah', salinKeranjang);
    window.addEventListener('suka-berubah', (e) => {
        if (typeof e.detail?.disukai !== 'boolean') return;

        jumlahSuka = Math.max(0, jumlahSuka + (e.detail.disukai ? 1 : -1));
        tulisSuka(jumlahSuka);
    });
}

document.addEventListener('DOMContentLoaded', pasangAngkaHero);
document.addEventListener('livewire:navigated', pasangAngkaHero);

/* ── Pemotong gambar sebelum unggah ────────────────────────────────────
 *
 * Input berkas dengan atribut `data-crop` ditahan di sini sebelum Livewire
 * sempat mengunggahnya. Tanpa penahanan, foto potret masuk apa adanya lalu
 * `object-cover` memangkasnya sendiri — bagian penting hilang dan kartu
 * produk terlihat berlubang.
 *
 * Cara kerjanya: listener `change` di fase capture menghentikan peramban
 * sebelum event mencapai input, sehingga `wire:model` tidak mengunggah
 * berkas asli. Setelah dipotong, berkas hasil dimasukkan ke input yang sama
 * lewat DataTransfer dan event `change` baru dikirim — kali ini dibiarkan
 * lewat supaya Livewire mengunggah hasil potongannya.
 */
const RASIO_POTONG = {
    product: [1200, 900],
    'hero-desktop': [1920, 1080],
    'hero-mobile': [1080, 1920],
};

let potongAntrean = [];
let potongHasil = [];
let potongIndeks = 0;
let potongInput = null;
let potongGambar = null;
let potongPratinjau = null;
let potongZoom = 1;
let potongX = 0;
let potongY = 0;
let potongTarget = [1200, 900];
let potongSeret = null;
let potongRAF = null;

const POTONG_PRATINJAU_MAKS = 960;

const potongEl = {};

function potongSiap() {
    if (potongEl.akar) return true;

    const akar = document.getElementById('pemotong');
    if (!akar) return false;

    potongEl.akar = akar;
    potongEl.kanvas = document.getElementById('pemotong-kanvas');
    potongEl.bingkai = document.getElementById('pemotong-bingkai');
    potongEl.zoom = document.getElementById('pemotong-zoom');
    potongEl.hitung = document.getElementById('pemotong-hitung');
    potongEl.pakai = document.getElementById('pemotong-pakai');
    potongEl.batal = document.getElementById('pemotong-batal');

    potongEl.zoom.addEventListener('input', function () {
        const baru = Number(this.value) || 1;
        if (potongZoom > 0) {
            const rasio = baru / potongZoom;
            potongX *= rasio;
            potongY *= rasio;
        }
        potongZoom = baru;
        jadwalkanPotong();
    });

    potongEl.pakai.addEventListener('click', potongKonfirmasi);
    potongEl.batal.addEventListener('click', potongBatal);

    const kanvas = potongEl.kanvas;
    kanvas.addEventListener('pointerdown', function (e) {
        if (!potongGambar) return;
        potongSeret = { x: e.clientX, y: e.clientY, px: potongX, py: potongY };
        kanvas.setPointerCapture(e.pointerId);
    });
    kanvas.addEventListener('pointermove', function (e) {
        if (!potongSeret) return;
        const skala = potongTarget[0] / Math.max(1, kanvas.clientWidth);
        potongX = potongSeret.px + (e.clientX - potongSeret.x) * skala;
        potongY = potongSeret.py + (e.clientY - potongSeret.y) * skala;
        jadwalkanPotong();
    });
    const lepas = function (e) {
        potongSeret = null;
        if (kanvas.hasPointerCapture?.(e.pointerId)) kanvas.releasePointerCapture(e.pointerId);
    };
    kanvas.addEventListener('pointerup', lepas);
    kanvas.addEventListener('pointercancel', lepas);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !akar.classList.contains('hidden')) potongBatal();
    });

    return true;
}

function potongMulai(input, berkas) {
    if (!potongSiap()) return;

    potongInput = input;
    potongAntrean = berkas;
    potongHasil = [];
    potongIndeks = 0;
    document.body.style.overflow = 'hidden';
    potongEl.akar.classList.remove('hidden');
    potongEl.akar.classList.add('flex');
    potongMuatBerikut();
}

function potongMuatBerikut() {
    if (potongIndeks >= potongAntrean.length) {
        potongSelesai();
        return;
    }

    const berkas = potongAntrean[potongIndeks];
    const kunci = potongInput.dataset.crop;
    potongTarget = RASIO_POTONG[kunci] || RASIO_POTONG.product;
    potongPratinjau = null;

    potongEl.hitung.textContent = potongAntrean.length > 1
        ? (potongIndeks + 1) + ' / ' + potongAntrean.length
        : '';

    potongEl.bingkai.style.aspectRatio = potongTarget[0] + ' / ' + potongTarget[1];

    const url = URL.createObjectURL(berkas);
    const gambar = new Image();

    gambar.onload = function () {
        URL.revokeObjectURL(url);
        potongGambar = gambar;
        potongPratinjau = buatPratinjau(gambar);
        potongZoom = 1;
        potongX = 0;
        potongY = 0;
        potongEl.zoom.value = '1';
        potongGambarUlang();
        potongEl.pakai.focus();
    };

    gambar.onerror = function () {
        URL.revokeObjectURL(url);
        potongGambar = null;
        potongPratinjau = null;
        potongIndeks++;
        potongMuatBerikut();
    };

    gambar.src = url;
}

/**
 * Sumber pratinjau yang lebih kecil dari foto asli.
 *
 * Foto 24 MP yang digambar ulang ke kanvas 960 px tetap menuntut peramban
 * mengambil sampel dari seluruh piksel sumber pada setiap gerakan pointer.
 * Sumber pratinjau 1600 px membuat interaksi tetap ringan; hasil akhir tetap
 * dirender dari gambar asli saat tombol Crop ditekan.
 */
function buatPratinjau(sumber) {
    const maks = 1600;
    const skala = Math.min(1, maks / Math.max(sumber.width, sumber.height));

    if (skala >= 1) return sumber;

    const kanvas = document.createElement('canvas');
    kanvas.width = Math.max(1, Math.round(sumber.width * skala));
    kanvas.height = Math.max(1, Math.round(sumber.height * skala));
    kanvas.getContext('2d').drawImage(sumber, 0, 0, kanvas.width, kanvas.height);

    return kanvas;
}

function jadwalkanPotong() {
    if (potongRAF !== null) return;

    potongRAF = window.requestAnimationFrame(function () {
        potongRAF = null;
        potongGambarUlang();
    });
}

function potongGambarUlang() {
    if (!potongGambar || !potongEl.kanvas) return;

    const [lebar, tinggi] = potongTarget;
    const kanvas = potongEl.kanvas;

    // Pratinjau tidak perlu beresolusi penuh. Menggambar 1920x1080 pada setiap
    // gerakan pointer membuat gambar besar terasa berat; kanvas pratinjau
    // dibatasi 960 px, sedangkan hasil akhir tetap dirender pada ukuran target
    // saat tombol Crop ditekan.
    const faktor = Math.min(1, POTONG_PRATINJAU_MAKS / Math.max(lebar, tinggi));
    const lebarPratinjau = Math.max(1, Math.round(lebar * faktor));
    const tinggiPratinjau = Math.max(1, Math.round(tinggi * faktor));

    if (kanvas.width !== lebarPratinjau) kanvas.width = lebarPratinjau;
    if (kanvas.height !== tinggiPratinjau) kanvas.height = tinggiPratinjau;

    gambarPotongan(kanvas.getContext('2d'), lebarPratinjau, tinggiPratinjau, faktor, potongPratinjau || potongGambar);
}

/**
 * Gambar potongan ke konteks berukuran tertentu.
 *
 * potongX/potongY disimpan dalam piksel target output; `faktor` memetakan
 * koordinat itu ke ukuran kanvas pratinjau. Saat menyimpan, faktor 1 dipakai
 * pada kanvas berukuran penuh dan sumber gambar asli.
 */
function gambarPotongan(konteks, lebarKanvas, tinggiKanvas, faktor, sumber) {
    const [lebar, tinggi] = potongTarget;

    konteks.clearRect(0, 0, lebarKanvas, tinggiKanvas);

    const dasar = Math.max(lebar / potongGambar.width, tinggi / potongGambar.height);
    const skala = dasar * potongZoom;
    const gambarLebar = potongGambar.width * skala;
    const gambarTinggi = potongGambar.height * skala;

    // Batas geser: gambar tidak boleh menyisakan tepi kosong di dalam bingkai.
    const batasX = Math.max(0, (gambarLebar - lebar) / 2);
    const batasY = Math.max(0, (gambarTinggi - tinggi) / 2);
    potongX = Math.min(batasX, Math.max(-batasX, potongX));
    potongY = Math.min(batasY, Math.max(-batasY, potongY));

    const x = (lebar - gambarLebar) / 2 + potongX;
    const y = (tinggi - gambarTinggi) / 2 + potongY;

    konteks.drawImage(
        sumber || potongGambar,
        x * faktor,
        y * faktor,
        gambarLebar * faktor,
        gambarTinggi * faktor,
    );
}

function potongKonfirmasi() {
    if (!potongGambar || !potongEl.kanvas) return;

    const [lebar, tinggi] = potongTarget;
    const kanvas = document.createElement('canvas');
    kanvas.width = lebar;
    kanvas.height = tinggi;
    gambarPotongan(kanvas.getContext('2d'), lebar, tinggi, 1);

    const berkasAsli = potongAntrean[potongIndeks];
    const jenisKeluaran = berkasAsli && berkasAsli.type === 'image/png' ? 'image/png' : 'image/jpeg';
    const ekstensi = jenisKeluaran === 'image/png' ? 'png' : 'jpg';
    const namaDasar = (berkasAsli?.name || 'gambar').replace(/\.[^.]+$/, '');

    const selesai = function (blob) {
        if (blob) {
            potongHasil.push(new File([blob], namaDasar + '-potong.' + ekstensi, {
                type: jenisKeluaran,
                lastModified: Date.now(),
            }));
        }

        potongIndeks++;
        potongMuatBerikut();
    };

    if (kanvas.toBlob) {
        kanvas.toBlob(selesai, jenisKeluaran, 0.9);
        return;
    }

    // Peramban tanpa toBlob: data URL tetap menghasilkan berkas yang sah.
    const data = kanvas.toDataURL(jenisKeluaran, 0.9);
    const biner = atob(data.split(',')[1]);
    const bytes = new Uint8Array(biner.length);

    for (let i = 0; i < biner.length; i++) bytes[i] = biner.charCodeAt(i);

    selesai(new Blob([bytes], { type: jenisKeluaran }));
}

function potongSelesai() {
    const input = potongInput;
    const hasil = potongHasil;

    potongTutup();

    if (!input) return;

    if (hasil.length === 0) {
        input.value = '';
        return;
    }

    const wadah = new DataTransfer();
    hasil.forEach(function (berkas) { wadah.items.add(berkas); });
    input.files = wadah.files;
    input.dataset.cropSiap = '1';

    // Event baru ini harus sampai ke Livewire. Penanda cropSiap membuat
    // listener di bawah membiarkannya lewat tanpa menahan lagi.
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

function potongBatal() {
    if (potongInput) potongInput.value = '';
    potongAntrean = [];
    potongHasil = [];
    potongIndeks = 0;
    potongTutup();
}

function potongTutup() {
    if (potongRAF !== null) {
        window.cancelAnimationFrame(potongRAF);
        potongRAF = null;
    }

    potongGambar = null;
    potongPratinjau = null;
    potongSeret = null;

    if (potongEl.akar) {
        potongEl.akar.classList.add('hidden');
        potongEl.akar.classList.remove('flex');
    }

    document.body.style.overflow = '';
}

document.addEventListener('change', function (e) {
    const input = e.target;

    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.crop) {
        return;
    }

    // Hasil potongan kita sendiri: biarkan Livewire menerimanya.
    if (input.dataset.cropSiap) {
        delete input.dataset.cropSiap;
        return;
    }

    if (!input.files || input.files.length === 0) return;

    e.stopPropagation();
    e.stopImmediatePropagation();
    potongMulai(input, Array.prototype.slice.call(input.files));
}, true);

/* ── Favicon panel ─────────────────────────────────────────────────────
 *
 * <link rel="icon"> ada di <head>, di luar wilayah morf Livewire. Setelah
 * favicon baru disimpan, komponen mengirim event ini supaya ikon tab berubah
 * tanpa perlu memuat ulang seluruh halaman pengaturan.
 */
window.addEventListener('favicon-berubah', function (event) {
    var url = event.detail && event.detail.url;

    if (! url) return;

    document.querySelectorAll('link[rel~="icon"][data-favicon]').forEach(function (link) {
        link.href = url;
    });
});

/* ── Kunci scroll halaman selama modal konfirmasi hapus terbuka ──────
 *
 * Modal hapus dirender di body lewat teleport dan tidak punya lifecycle
 * sendiri di komponen halaman. Server mengirim event saat modal dibuka,
 * ditutup, atau setelah penghapusan berhasil; listener ini hanya menambah
 * dan melepas kelas overflow-hidden pada body.
 */
function aturKunciScrollModal(aktif) {
    document.body.classList.toggle('overflow-hidden', aktif);
}

window.addEventListener('kunci-scroll-modal', function () { aturKunciScrollModal(true); });
window.addEventListener('lepas-scroll-modal', function () { aturKunciScrollModal(false); });
window.addEventListener('livewire:navigating', function () { aturKunciScrollModal(false); });
window.addEventListener('livewire:navigated', function () { aturKunciScrollModal(false); });
