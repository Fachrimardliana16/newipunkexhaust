/* Ipunk Exhaust - perilaku global sisi peramban.
   Tanpa pustaka besar. Alpine disediakan Livewire. */

/* Penanda bahwa JavaScript jalan. Dipasang SEBELUM apa pun supaya aturan CSS
   yang bergantung pada `html.js` tidak menyembunyikan isi ketika skrip gagal
   dimuat. */
document.documentElement.classList.add('js');

const THEME_KEY = 'iksan.theme';

/* Tema dipasang oleh skrip inline di <head> setiap layout. Panel dan toko
   memakai pilihan tersimpan; toko mengikuti preferensi sistem bila belum ada.
   Berkas ini TIDAK boleh menimpanya: dulu baris di sini memaksa `light`,
   sehingga tombol tema tampak mati — pilihan tersimpan hilang setiap halaman
   dimuat. */

window.iksanTheme = {
    get current() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    },
    set(theme) {
        document.documentElement.setAttribute('data-theme', theme);

        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (e) {
            // Mode privat / penyimpanan penuh: tema tetap berlaku untuk
            // halaman ini walau tidak dapat diingat setelah muat ulang.
        }

        window.iksanTheme.perbaruiIkon();
        window.iksanTheme.perbaruiMeta();
    },
    toggle() {
        this.set(this.current === 'dark' ? 'light' : 'dark');
    },

    /** theme-color mengikuti tema aktif; putih di tema terang, gelap di tema gelap. */
    perbaruiMeta() {
        const meta = document.querySelector('meta[data-tema-meta]');
        if (meta) meta.setAttribute('content', window.iksanTheme.current === 'dark' ? '#0b0f14' : '#FFFFFF');
    },

    /**
     * Tampilkan ikon dan status tombol tema sesuai tema aktif.
     *
     * Dulu pergantian ikon bersandar pada varian arbitrer Tailwind
     * [html[data-theme='dark']_&], yang rapuh: satu perubahan tanda kurung
     * membuat kedua ikon tampil bersamaan atau tidak tampil sama sekali, tanpa
     * galat apa pun. Sekarang kelasnya ditukar langsung, dan keadaannya
     * terbaca dari DOM.
     */
    perbaruiIkon() {
        const gelap = window.iksanTheme.current === 'dark';

        document.querySelectorAll('[data-aksi="ganti-tema"]').forEach((el) => {
            el.setAttribute('aria-pressed', gelap ? 'true' : 'false');
        });

        document.querySelectorAll('[data-tema-ikon]').forEach((el) => {
            const untukTemaGelap = el.dataset.temaIkon === 'gelap';
            el.classList.toggle('hidden', untukTemaGelap !== gelap);
            el.classList.toggle('block', untukTemaGelap === gelap);
        });
    },
};

window.iksanTheme.perbaruiIkon();
window.iksanTheme.perbaruiMeta();

/* Hanya panel /admin yang menjadi PWA.
   Di panel, service worker admin dipasang agar langganan push bisa dibuat dan
   panel dapat dipasang di layar utama. Di toko depan, service worker lama
   (scope root dari PWA toko sebelumnya) dicabut beserta cache-nya. Panel tidak
   pernah di-cache oleh service worker karena memuat data pesanan/pelanggan. */
(function () {
    if (!('serviceWorker' in navigator)) return;

    if (document.querySelector('meta[name="admin-pwa"]')) {
        const versi = document.documentElement.getAttribute('data-sw-versi') || '';

        // Buang pendaftaran lama scope root (/sw.js) yang dulu dipakai toko.
        navigator.serviceWorker.getRegistration('/').then((root) => {
            if (root && root.scope === location.origin + '/') {
                return root.unregister();
            }
            return null;
        }).catch(() => {});

        navigator.serviceWorker
            .register('/admin-sw.js?v=' + encodeURIComponent(versi), { scope: '/admin' })
            .catch(() => {});

        return;
    }

    // Toko depan bukan PWA: lepaskan service worker scope root dan cache-nya.
    navigator.serviceWorker.getRegistrations().then((daftar) => {
        daftar.forEach((sw) => {
            if (sw.scope === location.origin + '/') sw.unregister();
        });
    }).catch(() => {});

    if (window.caches && caches.keys) {
        caches.keys().then((kunci) => kunci.forEach((k) => caches.delete(k))).catch(() => {});
    }
})();

/* Header admin dirender ulang setiap wire:navigate. Markup barunya kembali ke
   keadaan awal (ikon matahari tersembunyi), jadi ikon harus disesuaikan lagi
   setelah navigasi — kalau tidak, tema gelap menampilkan ikon bulan dan
   tombolnya terlihat tidak bereaksi. */
document.addEventListener('livewire:navigated', () => {
    // Livewire mengganti isi dokumen dengan HTML server; kelas `js` yang
    // dipasang app.js saat muat pertama ikut hilang. Akibatnya aturan
    // `html:not(.js)` menyembunyikan tombol tema setelah navigasi. Pasang
    // kembali sebelum aturan lain berjalan.
    document.documentElement.classList.add('js');

    // HTML server selalu membawa data-theme="light" sebagai keadaan awal.
    // Tanpa baris ini, berpindah halaman lewat wire:navigate mengembalikan
    // tema ke terang sampai pengunjung memuat ulang seluruh halaman.
    try {
        const tersimpan = localStorage.getItem(THEME_KEY);
        if (tersimpan === 'light' || tersimpan === 'dark') {
            document.documentElement.setAttribute('data-theme', tersimpan);
        }
    } catch (e) {
        // Penyimpanan tidak tersedia; biarkan keadaan yang sudah ada.
    }

    window.iksanTheme.perbaruiIkon();
    window.iksanTheme.perbaruiMeta();
});

/**
 * Satu pendengar klik untuk seluruh halaman.
 *
 * CSP proyek ini tidak memuat 'unsafe-inline', sehingga atribut onclick di
 * dalam HTML tidak pernah dijalankan. Penanganan lewat data-aksi membuat
 * tombol tetap bekerja tanpa membuka 'unsafe-inline' dan tanpa bergantung
 * pada Alpine — penting karena tombol tema juga ada di halaman yang belum
 * menjalankan Alpine.
 */
document.addEventListener('click', (event) => {
    const pemicu = event.target.closest('[data-aksi]');

    if (!pemicu) {
        return;
    }

    const aksi = pemicu.dataset.aksi;

    // Tombol tema di navbar panel. Ikon ditukar oleh perbaruiIkon(), dan
    // pilihan disimpan agar bertahan setelah navigasi Livewire.
    if (aksi === 'ganti-tema') {
        window.iksanTheme.toggle();
        return;
    }

    // Tombol cari di mana pun: navbar, hero beranda, drawer.
    //
    // Panel pencarian ada di navbar, dan navbar memakai Alpine (x-data di
    // pembungkusnya). Yang dicari adalah pembungkus ITU — bukan x-data
    // terdekat — karena tombol di hero berada di luar navbar. Bila Alpine
    // belum siap, tombol jatuh ke halaman katalog supaya tidak mati.
    if (aksi === 'buka-cari') {
        // Header dirender dari partial navbar: penanda `.race-navbar__signal`
        // ada di dalamnya, dan pembungkus x-data adalah induk dua tingkat.
        const header = document.querySelector('header.race-navbar');
        const pembungkus = header?.parentElement;
        const data = pembungkus?._x_dataStack?.[0];

        if (data && typeof data.bukaCari === 'function') {
            data.bukaCari();
        } else if (data && 'cari' in data) {
            data.cari = true;
        } else {
            window.location.href = '/products';
        }
    }

    // Halaman cetak: resi, invoice, surat jalan. Tombolnya memanggil
    // window.print() dari berkas ini, bukan dari atribut onclick, karena CSP
    // proyek ini tidak memuat 'unsafe-inline'.
    if (aksi === 'cetak') {
        window.print();
    }

    // Persetujuan cookie. Cookie izin ditulis dari sini supaya middleware
    // ZonaPelanggan dapat menulis cookie zona pada permintaan BERIKUTNYA:
    // menuliskannya dari server berarti membacanya pada permintaan yang sama,
    // saat pembeli belum menekan apa pun.
    if (aksi === 'cookie-setuju') {
        window.iksanCookie.setuju();
    }

    // Menolak analitik tetap diperlakukan sebagai pilihan: banner tidak
    // muncul lagi, dan skrip analitik tidak pernah dicetak oleh server.
    if (aksi === 'cookie-tolak') {
        window.iksanCookie.tolak();
    }
});

/**
 * Pemberitahuan cookie.
 *
 * Nama cookie ditulis apa adanya di sini (bukan diterima dari server) karena
 * nilainya hanya perlu dibaca oleh skrip ini — sama dengan cara ZonaPelanggan
 * membacanya di PHP. Cookie ini tidak dienkripsi oleh Laravel dengan sengaja,
 * jadi keduanya membaca nilai yang sama.
 */
window.iksanCookie = {
    get key() {
        return 'iksan_izin';
    },

    /**
     * Pilihan analitik. Keberadaan cookie ini berarti pembeli sudah memilih —
     * `1` menerima, `0` menolak. Nilainya dibaca server saat merender skrip
     * Google Analytics dan Meta Pixel.
     */
    get keyAnalitik() {
        return 'iksan_analitik';
    },

    get disetujui() {
        try {
            return document.cookie
                .split('; ')
                .some((baris) => baris.startsWith(this.keyAnalitik + '='));
        } catch (e) {
            return false;
        }
    },

    tulis(nama, nilai) {
        // Satu tahun, sama dengan cookie zona. Hati-hati: tanpa SameSite,
        // cookie ini ikut terkirim pada permintaan lintas situs.
        document.cookie =
            nama +
            '=' +
            nilai +
            '; path=/; max-age=31536000; SameSite=Lax' +
            (window.location.protocol === 'https:' ? '; Secure' : '');
    },

    setuju() {
        this.tulis(this.keyAnalitik, '1');
        this.tulis(this.key, '1');

        // Muat ulang: skrip analitik hanya dirender server bila cookie izin
        // sudah ada, jadi halaman yang sedang tampil belum memuatnya.
        window.location.reload();
    },

    tolak() {
        this.tulis(this.keyAnalitik, '0');

        const notice = document.getElementById('cookie-notice');
        if (notice) {
            notice.classList.add('hidden');
        }
    },

    /** Tampilkan pemberitahuan hanya bila belum ada pilihan. */
    perbarui() {
        if (this.disetujui) {
            return;
        }

        const notice = document.getElementById('cookie-notice');
        if (!notice) {
            return;
        }

        const hero = document.querySelector('[data-hero]');
        const ponsel = window.matchMedia('(max-width: 639px)').matches;

        // Di ponsel, hero mengisi layar pertama. Banner ditunda sampai pembeli
        // mulai menggulir (atau delapan detik bila ia hanya membaca), supaya
        // gambar hero tidak tertutup pada tampilan pertama.
        if (!hero || !ponsel) {
            notice.classList.remove('hidden');
            return;
        }

        let jam = 0;

        const tampil = () => {
            notice.classList.remove('hidden');
            window.removeEventListener('scroll', cek);
            window.clearTimeout(jam);
        };

        const cek = () => {
            if (window.scrollY > 120) {
                tampil();
            }
        };

        if (window.scrollY > 120) {
            tampil();
            return;
        }

        window.addEventListener('scroll', cek, { passive: true });
        jam = window.setTimeout(tampil, 8000);
    },
};

window.iksanCookie.perbarui();

/* Bar navigasi bawah disembunyikan saat mengetik, agar tidak menutupi keyboard. */
document.addEventListener(
    'focusin',
    (event) => {
        const target = event.target;
        const typing =
            target instanceof HTMLElement &&
            (target.tagName === 'INPUT' ||
                target.tagName === 'TEXTAREA' ||
                target.isContentEditable) &&
            target.dataset.hideBottomNav !== 'false';
        document.documentElement.toggleAttribute('data-typing', typing);
    },
    true,
);

document.addEventListener(
    'focusout',
    () => document.documentElement.removeAttribute('data-typing'),
    true,
);

/* ── Dropzone unggah ────────────────────────────────────────────────
 *
 * Menjatuhkan berkas ke kotak yang sama dengan memilih lewat dialog. Berkas
 * dari `DataTransfer` disalin ke input asli lalu `change` dipancarkan ulang,
 * sehingga jalur Livewire dan pemotongan gambar berjalan persis seperti
 * pemilihan manual — tidak ada jalur unggah kedua yang perlu dirawat.
 */
(function () {
    let zonaAktif = null;

    const zonaDari = function (target) {
        return target instanceof Element ? target.closest('[data-dropzone]') : null;
    };

    document.addEventListener('dragover', function (e) {
        const zona = zonaDari(e.target);

        if (!zona) return;

        e.preventDefault();

        if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
        if (zonaAktif && zonaAktif !== zona) zonaAktif.classList.remove('is-dragover');
        zona.classList.add('is-dragover');
        zonaAktif = zona;
    });

    // `dragleave` juga menyala saat kursor melewati anak-anak kotak. Hanya
    // lepaskan penanda bila kursor benar-benar keluar dari zona.
    document.addEventListener('dragleave', function (e) {
        const zona = zonaDari(e.target);

        if (!zona) return;
        if (e.relatedTarget instanceof Node && zona.contains(e.relatedTarget)) return;

        zona.classList.remove('is-dragover');
        if (zonaAktif === zona) zonaAktif = null;
    });

    document.addEventListener('drop', function (e) {
        const zona = zonaDari(e.target);

        if (!zona) return;

        e.preventDefault();
        zona.classList.remove('is-dragover');
        if (zonaAktif === zona) zonaAktif = null;

        const input = zona.querySelector('input[type="file"]');
        const daftar = e.dataTransfer && e.dataTransfer.files;

        if (!input || !daftar || daftar.length === 0) return;

        const wadah = new DataTransfer();
        const berkas = input.multiple ? Array.from(daftar) : [daftar[0]];

        berkas.forEach(function (b) { wadah.items.add(b); });

        input.files = wadah.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });
})();

/* Nama berkas yang dipilih, ditampilkan di dalam dropzone. */
document.addEventListener('change', function (e) {
    const input = e.target;

    if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;

    const zona = input.closest('[data-dropzone]');
    const nama = zona && zona.querySelector('[data-upload-name]');

    if (!nama) return;

    if (input.files && input.files.length > 0) {
        nama.textContent = input.multiple
            ? input.files.length + ' files selected'
            : input.files[0].name;
        nama.hidden = false;
    } else {
        nama.textContent = '';
        nama.hidden = true;
    }
});

/* ── Kompres gambar sebelum upload ────────────────────────────────
 *
 * Server tetap mengubah semua gambar menjadi WebP, tetapi tanpa langkah ini
 * foto kamera 5 MB tetap harus menyeberangi jaringan dari komputer admin.
 * Kompresi di peramban memperkecil unggahan lebih dulu, tanpa memotong
 * orientasi gambar. Hasil akhir di server tetap menjadi sumber kebenaran.
 */
(function () {
    const OPSI_KOMPRES = {
        product: { maks: 2000, kualitas: 0.82, cadangan: 'image/jpeg' },
        logo: { maks: 1600, kualitas: 0.9, cadangan: 'image/png' },
        favicon: { maks: 512, kualitas: 0.9, cadangan: 'image/png' },
        proof: { maks: 2500, kualitas: 0.9, cadangan: 'image/jpeg' },
    };

    let webpDidukung = null;

    function keBlob(kanvas, tipe, kualitas) {
        return new Promise(function (resolve) {
            kanvas.toBlob(resolve, tipe, kualitas);
        });
    }

    async function cekWebp() {
        if (webpDidukung !== null) return webpDidukung;

        try {
            const kanvas = document.createElement('canvas');
            kanvas.width = 1;
            kanvas.height = 1;
            const blob = await keBlob(kanvas, 'image/webp', 0.8);
            webpDidukung = !!blob && blob.type === 'image/webp';
        } catch (e) {
            webpDidukung = false;
        }

        return webpDidukung;
    }

    async function muatGambar(berkas) {
        if (typeof createImageBitmap === 'function') {
            try {
                return await createImageBitmap(berkas, { imageOrientation: 'from-image' });
            } catch (e) {
                // Safari lama tidak menerima opsi createImageBitmap; pakai Image.
            }
        }

        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(berkas);
            const gambar = new Image();

            gambar.onload = function () {
                URL.revokeObjectURL(url);
                resolve(gambar);
            };

            gambar.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Gambar tidak dapat dibaca.'));
            };

            gambar.src = url;
        });
    }

    async function kompresBerkas(berkas, opsi) {
        if (!berkas.type || !berkas.type.startsWith('image/')) return berkas;

        const gambar = await muatGambar(berkas);
        const lebarAsli = gambar.width || gambar.naturalWidth || 0;
        const tinggiAsli = gambar.height || gambar.naturalHeight || 0;

        if (lebarAsli === 0 || tinggiAsli === 0) {
            if (gambar.close) gambar.close();
            return berkas;
        }

        const skala = Math.min(1, opsi.maks / Math.max(lebarAsli, tinggiAsli));
        const lebar = Math.max(1, Math.round(lebarAsli * skala));
        const tinggi = Math.max(1, Math.round(tinggiAsli * skala));

        const kanvas = document.createElement('canvas');
        kanvas.width = lebar;
        kanvas.height = tinggi;

        const konteks = kanvas.getContext('2d');
        const tipe = (await cekWebp()) ? 'image/webp' : opsi.cadangan;

        // JPEG tidak mengenal transparansi; beri latar putih agar tidak menjadi
        // hitam. PNG/WebP tetap menyimpan alpha untuk logo.
        if (tipe === 'image/jpeg') {
            konteks.fillStyle = '#ffffff';
            konteks.fillRect(0, 0, lebar, tinggi);
        }

        konteks.drawImage(gambar, 0, 0, lebar, tinggi);

        if (gambar.close) gambar.close();

        const blob = await keBlob(kanvas, tipe, opsi.kualitas);

        if (!blob) return berkas;

        const ekstensi = tipe === 'image/webp' ? 'webp' : (tipe === 'image/png' ? 'png' : 'jpg');
        const nama = (berkas.name || 'gambar').replace(/\.[^.]+$/, '') + '.' + ekstensi;

        return new File([blob], nama, {
            type: tipe,
            lastModified: Date.now(),
        });
    }

    async function prosesKompresi(input) {
        const opsi = OPSI_KOMPRES[input.dataset.compress] || OPSI_KOMPRES.product;
        const daftar = Array.from(input.files || []);
        const hasil = [];

        for (const berkas of daftar) {
            try {
                hasil.push(await kompresBerkas(berkas, opsi));
            } catch (e) {
                // Format yang tidak dapat didekode peramban diteruskan apa
                // adanya; validasi dan pemrosesan server tetap menjadi penjaga.
                hasil.push(berkas);
            }
        }

        if (!('DataTransfer' in window)) {
            input.dataset.compressSiap = '1';
            input.dispatchEvent(new Event('change', { bubbles: true }));

            return;
        }

        const wadah = new DataTransfer();
        hasil.forEach(function (berkas) { wadah.items.add(berkas); });

        input.files = wadah.files;
        input.dataset.compressSiap = '1';
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    document.addEventListener('change', function (e) {
        const input = e.target;

        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.compress) {
            return;
        }

        // Hasil kompresi kita sendiri: biarkan Livewire menerimanya.
        if (input.dataset.compressSiap) {
            delete input.dataset.compressSiap;
            return;
        }

        if (!input.files || input.files.length === 0) return;

        e.stopPropagation();
        e.stopImmediatePropagation();
        void prosesKompresi(input);
    }, true);
})();

/* ═══ Bidang formulir dan pesan galatnya ═══════════════════════════════════

   Setiap @error() merender <p class="field-error">, tetapi bidangnya tidak
   pernah ditandai aria-invalid atau dihubungkan ke pesan itu. Pembaca layar
   karena itu tidak tahu bidang mana yang salah: pesannya dibacakan di luar
   konteks, dan fokus tetap berpindah ke bidang berikutnya tanpa peringatan.

   Ditangani sekali di sini, bukan di setiap template: jumlah formulirnya
   puluhan, dan menambal satu per satu berarti setiap formulir baru harus
   ingat melakukannya sendiri.

   Pengamat DOM diperlukan karena Livewire mengganti isi formulir setelah
   validasi — saat halaman dimuat pesan galatnya belum ada. */
(function () {
    var nomor = 0;
    var fokusSetelahValidasi = false;

    // Tandai bahwa pengguna baru saja mengirim formulir. Hanya pada
    // kesempatan itu fokus boleh dipindahkan ke galat pertama; tanpa flag ini
    // pengamat DOM akan merebut fokus setiap kali Livewire memperbarui UI.
    document.addEventListener('click', function (event) {
        if (event.target.closest('button[type="submit"], [type="submit"]')) {
            fokusSetelahValidasi = true;
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Enter'
            && event.target.closest('input, textarea, select')
            && event.target.form) {
            fokusSetelahValidasi = true;
        }
    }, true);

    function tandai(akar) {
        if (!akar || !akar.querySelectorAll) return;

        akar.querySelectorAll('.field-error').forEach(function (pesan) {
            var bidang = pesan.parentElement
                && pesan.parentElement.querySelector('input, select, textarea');

            if (!bidang) return;

            if (!pesan.id) pesan.id = 'galat-bidang-' + (++nomor);
            if (!bidang.id) bidang.id = 'bidang-' + (++nomor);

            // Diucapkan saat muncul; tanpa ini pengguna pembaca layar baru
            // tahu ada galat setelah menjelajah ke pesannya.
            pesan.setAttribute('role', 'alert');
            bidang.setAttribute('aria-invalid', 'true');

            var dijelaskan = (bidang.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter(Boolean);

            if (dijelaskan.indexOf(pesan.id) === -1) {
                dijelaskan.push(pesan.id);
                bidang.setAttribute('aria-describedby', dijelaskan.join(' '));
            }
        });

        // Bidang yang galatnya sudah hilang harus dilepas penandanya, kalau
        // tidak ia terus diumumkan sebagai tidak sah.
        akar.querySelectorAll('[aria-invalid="true"]').forEach(function (bidang) {
            var wadah = bidang.parentElement;

            if (!wadah || !wadah.querySelector('.field-error')) {
                bidang.removeAttribute('aria-invalid');
            }
        });

        if (fokusSetelahValidasi) {
            // Galat bidang lebih spesifik; galat utama (mis. honeypot atau
            // nama tidak valid) tidak menandai bidang, jadi ia yang dituju.
            var pertama = akar.querySelector('[aria-invalid="true"]')
                || akar.querySelector('[data-galat-utama]');

            if (pertama) {
                fokusSetelahValidasi = false;

                // Livewire masih menyelesaikan morph setelah callback ini;
                // fokus yang dipasang terlalu awal hilang bersama node lama.
                window.setTimeout(function () {
                    var target = document.querySelector('[aria-invalid="true"]')
                        || document.querySelector('[data-galat-utama]');

                    if (!target) return;

                    target.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    target.focus({ preventScroll: true });
                }, 120);
            }
        }
    }

    var tertunda = false;

    function jadwalkan() {
        if (tertunda) return;

        tertunda = true;
        requestAnimationFrame(function () {
            tertunda = false;
            tandai(document);
        });
    }

    document.addEventListener('DOMContentLoaded', jadwalkan);
    document.addEventListener('livewire:navigated', jadwalkan);

    if (window.MutationObserver) {
        new MutationObserver(jadwalkan).observe(document.documentElement, {
            childList: true,
            subtree: true,
        });
    }
})();

/* Jebakan fokus untuk panel dialog.
 *
 * Drawer menu memakai role="dialog" dan aria-modal="true", tetapi tanpa
 * jebakan fokus Tab tetap berjalan ke tautan di belakang lapisan gelap —
 * pengguna papan tik bisa "keluar" dari dialog yang katanya modal. Escape
 * dan fokus awal sudah ditangani Alpine di navbar; berkas ini hanya menjaga
 * ujung-ujung daftar fokus. */
window.jebakFokus = function (peristiwa, panel) {
    if (!panel || peristiwa.key !== 'Tab') return;

    var semua = panel.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), ' +
        'select:not([disabled]), textarea:not([disabled]), ' +
        '[tabindex]:not([tabindex="-1"])'
    );

    var bisaFokus = Array.prototype.filter.call(semua, function (el) {
        return el.offsetParent !== null;
    });

    if (bisaFokus.length === 0) return;

    var pertama = bisaFokus[0];
    var terakhir = bisaFokus[bisaFokus.length - 1];

    if (peristiwa.shiftKey && document.activeElement === pertama) {
        peristiwa.preventDefault();
        terakhir.focus();
    } else if (!peristiwa.shiftKey && document.activeElement === terakhir) {
        peristiwa.preventDefault();
        pertama.focus();
    }
};

/* ── reCAPTCHA di checkout (v3 atau v2 Checkbox) ─────────────────
 *
 * Kunci reCAPTCHA tidak membawa penanda versi yang bisa dibaca dari
 * peramban. Karena itu skrip dimuat dengan parameter render=SITEKEY: untuk
 * kunci v3, execute() langsung mengembalikan token; untuk kunci v2 (script
 * yang sama tetap menyediakan render()), execute() ditolak lalu widget
 * checkbox dirender sebagai cadangan. Dengan begitu kunci v2 maupun v3
 * sama-sama bekerja tanpa pengaturan tambahan.
 */
(function () {
    let menunggu = [];
    const NAMA_EVENT = 'recaptcha-token';

    function kirimToken(token) {
        window.iksanRecaptchaToken = token || '';
        window.dispatchEvent(new CustomEvent(NAMA_EVENT, { detail: { token: token || '' } }));
    }

    function muatGoogle(sitekey, cb) {
        if (window.grecaptcha && typeof window.grecaptcha.render === 'function') {
            cb();
            return;
        }

        menunggu.push(cb);

        const lama = document.querySelector('script[data-recaptcha-script]');
        if (lama) {
            if (lama.dataset.sitekey === sitekey) return;
            lama.remove();
            menunggu = [cb];
        }

        const s = document.createElement('script');
        s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(sitekey);
        s.async = true;
        s.defer = true;
        s.dataset.recaptchaScript = '1';
        s.dataset.sitekey = sitekey;
        s.onload = function () {
            const jalankan = function () {
                const daftar = menunggu.splice(0);
                daftar.forEach(function (fn) { fn(); });
            };
            if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
                window.grecaptcha.ready(jalankan);
            } else {
                jalankan();
            }
        };
        s.onerror = function () { menunggu = []; };
        document.head.appendChild(s);
    }

    function pasangV2(wadah, sitekey) {
        const bungkus = wadah.closest('[data-recaptcha-wrap]');
        if (bungkus) bungkus.classList.remove('hidden');

        try {
            wadah._widget = window.grecaptcha.render(wadah, {
                sitekey: sitekey,
                hl: wadah.dataset.lang || document.documentElement.lang || 'en',
                callback: function (token) { kirimToken(token); },
                'expired-callback': function () { kirimToken(''); },
                'error-callback': function () { kirimToken(''); },
            });
            wadah.dataset.terpasang = 'v2';
        } catch (e) {
            wadah.dataset.terpasang = 'gagal';
        }
    }

    function pasangRecaptcha() {
        const wadahList = Array.from(document.querySelectorAll('[data-recaptcha]'))
            .filter(function (wadah) { return !wadah.dataset.terpasang; });
        if (wadahList.length === 0) return;

        // Navigasi baru: token halaman sebelumnya tidak boleh terbawa.
        window.iksanRecaptchaToken = '';

        wadahList.forEach(function (wadah) {
            const sitekey = wadah.dataset.sitekey;
            if (!sitekey) return;

            wadah.dataset.terpasang = 'memuat';

            muatGoogle(sitekey, function () {
                if (wadah.dataset.terpasang !== 'memuat' || !wadah.isConnected) return;

                const cobaV3 = (typeof window.grecaptcha.execute === 'function')
                    ? window.grecaptcha.execute(sitekey, { action: 'checkout' })
                    : null;

                if (!cobaV3 || typeof cobaV3.then !== 'function') {
                    pasangV2(wadah, sitekey);
                    return;
                }

                cobaV3.then(function (token) {
                    if (wadah.dataset.terpasang !== 'memuat') return;
                    if (!token) throw new Error('token kosong');

                    wadah.dataset.terpasang = 'v3';
                    const bungkus = wadah.closest('[data-recaptcha-wrap]');
                    if (bungkus) bungkus.classList.add('hidden');
                    kirimToken(token);

                    // Token v3 berlaku sekitar 2 menit; perbarui sebelum kedaluwarsa.
                    wadah._timer = setInterval(function () {
                        if (wadah.dataset.terpasang !== 'v3' || !wadah.isConnected) {
                            clearInterval(wadah._timer);
                            return;
                        }
                        window.grecaptcha.execute(sitekey, { action: 'checkout' })
                            .then(function (t) { if (t) kirimToken(t); })
                            .catch(function () {});
                    }, 90000);
                }).catch(function () {
                    if (wadah.dataset.terpasang === 'memuat') pasangV2(wadah, sitekey);
                });
            });
        });
    }

    window.iksanRecaptchaReset = function () {
        document.querySelectorAll('[data-recaptcha]').forEach(function (wadah) {
            if (wadah.dataset.terpasang === 'v3' && window.grecaptcha && typeof window.grecaptcha.execute === 'function') {
                kirimToken('');
                const sitekey = wadah.dataset.sitekey;
                window.grecaptcha.execute(sitekey, { action: 'checkout' })
                    .then(function (t) { if (t) kirimToken(t); })
                    .catch(function () {});
                return;
            }

            if (wadah.dataset.terpasang === 'v2' && window.grecaptcha && typeof wadah._widget === 'number') {
                try { window.grecaptcha.reset(wadah._widget); } catch (e) {}
            }
        });
    };

    // Dipakai formulir yang menampilkan ulang widget setelah komponen
    // berpindah keadaan (mis. Contact → "kirim pesan lain").
    window.iksanRecaptchaPasang = pasangRecaptcha;

    document.addEventListener('livewire:navigated', pasangRecaptcha);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangRecaptcha);
    } else {
        pasangRecaptcha();
    }
})();
