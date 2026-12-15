/* Service worker khusus panel admin (/admin).
 *
 * Sengaja TIDAK menyimpan halaman atau tanggapan admin di cache: halaman
 * panel memuat data pesanan dan pelanggan. Yang dibutuhkan PWA di sini hanya
 * penerimaan push dan pembukaan jendela panel saat notifikasi diketuk.
 * Pendengar fetch kosong tetap dipasang karena syarat pemasangan PWA.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', () => {
    // Biarkan peramban menangani semua permintaan langsung ke jaringan.
});

self.addEventListener('push', (event) => {
    if (! event.data) return;

    let muatan;

    try {
        muatan = event.data.json();
    } catch (e) {
        muatan = { title: 'Panel', body: event.data.text() };
    }

    const judul = muatan.title || 'Panel';
    const opsi = {
        body: muatan.body || '',
        icon: muatan.icon || '/ikon-pwa-192.png',
        badge: muatan.badge || '/ikon-pwa-192.png',
        tag: muatan.tag || 'panel-admin',
        renotify: Boolean(muatan.renotify),
        data: { url: muatan.url || '/admin' },
    };

    event.waitUntil(self.registration.showNotification(judul, opsi));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const tujuan = (event.notification.data && event.notification.data.url) || '/admin';
    const alamat = new URL(tujuan, self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((daftar) => {
            for (const klien of daftar) {
                if (klien.url === alamat && 'focus' in klien) {
                    return klien.focus();
                }
            }

            if (self.clients.openWindow) {
                return self.clients.openWindow(alamat);
            }

            return undefined;
        }),
    );
});
