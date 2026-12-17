<?php

namespace App\Support;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Pengirim notifikasi ke admin: web push, dengan surel sebagai cadangan.
 *
 * Dua jalur dipakai bersama, dan urutannya bukan hiasan:
 *
 *   WEB PUSH  — muncul seperti pesan WhatsApp, muncul di layar walau panel
 *               tidak terbuka. Inilah yang diminta. Butuh izin peramban, dan
 *               iOS Safari baru mendukungnya dari 16.4.
 *   SUREL     — selalu ada, selalu terkirim. Dipakai BILA push tidak ada
 *               antena (belum ada langganan), atau izin belum diberikan.
 *
 * Yang penting: kegagalan push TIDAK menggagalkan apa pun. Notifikasi adalah
 * kabar, bukan pekerjaan; pesanan yang gagal terkirim kabarnya tetap sah.
 * Kegagalan hanya dicatat, dan langganan yang sudah mati dibuang supaya
 * pengiriman berikutnya tidak menyia-nyiakan waktu ke alamat kosong.
 */
class NotifikasiPush
{
    /** Butir yang dikirim: judul + isi. */
    public const KUNCI_BATAS_PER_KIRIM = 20;

    /**
     * Apakah alamat push menunjuk layanan push yang dikenal.
     *
     * Endpoint datang dari peramban, tetapi server yang melakukan POST ke
     * alamat itu. Tanpa batasan ini, admin yang jahat (atau akunnya diambil
     * alih) dapat mendaftarkan alamat internal dan memakai server toko untuk
     * memanggilnya.
     */
    public static function endpointAman(string $endpoint): bool
    {
        $bagian = parse_url($endpoint);

        if (! is_array($bagian)
            || strtolower((string) ($bagian['scheme'] ?? '')) !== 'https'
            || filled($bagian['user'] ?? null)
            || filled($bagian['pass'] ?? null)) {
            return false;
        }

        $port = $bagian['port'] ?? null;

        if ($port !== null && (int) $port !== 443) {
            return false;
        }

        $host = strtolower((string) ($bagian['host'] ?? ''));

        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        $persis = [
            'fcm.googleapis.com',
            'updates.push.services.mozilla.com',
            'push.services.mozilla.com',
        ];

        if (in_array($host, $persis, true)) {
            return true;
        }

        foreach (['.notify.windows.com', '.push.apple.com'] as $akhiran) {
            if (str_ends_with($host, $akhiran)) {
                return true;
            }
        }

        return false;
    }

    public static function siap(): bool
    {
        return filled(config('services.vapid.public_key'))
            && filled(config('services.vapid.private_key'));
    }

    /**
     * Kirim ke satu pengguna (admin), lewat semua perangkatnya.
     *
     * @return array{push: int, surel: bool, alasan: string|null}
     */
    public static function ke(User $pengguna, string $judul, string $isi, string $url = ''): array
    {
        $hasil = ['push' => 0, 'surel' => false, 'alasan' => null];

        if (! self::siap()) {
            $hasil['alasan'] = 'kunci VAPID belum dipasang';

            return $hasil;
        }

        $langganan = PushSubscription::query()
            ->where('user_id', $pengguna->getKey())
            ->limit(self::KUNCI_BATAS_PER_KIRIM)
            ->get();

        if ($langganan->isEmpty()) {
            $hasil['alasan'] = 'belum ada perangkat berlangganan';

            return $hasil;
        }

        $muatan = json_encode([
            'title' => $judul,
            'body' => $isi,
            // Alamat yang dibuka saat notifikasi diklik. Dibatasi ke panel:
            // notifikasi panel tidak boleh membuka halaman depan.
            'url' => $url !== '' ? $url : route('admin.dashboard', absolute: false),
            'icon' => '/ikon-pwa-192.png',
            'badge' => '/ikon-pwa-192.png',
            'tag' => 'panel-admin',
            // Notifikasi dengan tag sama saling menimpa: sepuluh pesanan baru
            // menghasilkan sepuluh notifikasi bertumpuk, bukan satu yang
            // menyebut jumlahnya.
            'renotify' => true,
        ], JSON_UNESCAPED_UNICODE);

        $push = new WebPush([
            'VAPID' => [
                'subject' => config('services.vapid.subject'),
                'publicKey' => config('services.vapid.public_key'),
                'privateKey' => config('services.vapid.private_key'),
            ],
        ]);

        // queueNotification() mengembalikan void — tidak ada hasil per
        // perangkat untuk disimpan. Laporan baru muncul di flush(), dan satu-
        // satunya penghubung yang stabil adalah endpoint langganan.
        $perEndpoint = [];

        foreach ($langganan as $satu) {
            // Langganan lama yang endpoint-nya tidak aman dilewati, bukan
            // dikirimi. Baris seperti itu seharusnya tidak pernah dibuat lagi.
            if (! self::endpointAman((string) $satu->endpoint)) {
                continue;
            }

            $perEndpoint[$satu->endpoint] = $satu;

            $langgananPush = Subscription::create([
                'endpoint' => $satu->endpoint,
                'publicKey' => $satu->public_key,
                'authToken' => $satu->auth_token,
            ]);

            $push->queueNotification($langgananPush, $muatan ?: '');
        }

        // Satu proses untuk semua perangkat: koneksi ke layanan push dipakai
        // bersama, bukan satu perangkat satu koneksi.
        foreach ($push->flush() as $laporan) {
            $satu = $perEndpoint[$laporan->getEndpoint()] ?? null;

            if ($satu === null) {
                continue;
            }

            if ($laporan->isSuccess()) {
                $hasil['push']++;
                $satu->forceFill(['last_used_at' => now()])->save();

                continue;
            }

            // 404/410: langganan sudah tidak berlaku. Dibuang supaya notifikasi
            // berikutnya tidak menyia-nyiakan waktu ke alamat kosong.
            if ($laporan->isSubscriptionExpired()) {
                $satu->delete();

                continue;
            }
        }

        if ($hasil['push'] === 0) {
            $hasil['alasan'] = 'tidak ada perangkat yang menerima push';

            return $hasil;
        }

        return $hasil;
    }

    /** Ringkasan saja: "ada 3 notifikasi baru" dengan tautannya. */
    public static function keSemuaAdmin(string $judul, string $isi, string $url = ''): void
    {
        // Hanya peran yang memang memantau pesanan atau stok. Peran kustom
        // dengan izin konten saja tidak boleh menerima nomor pesanan/total
        // lewat push atau email hanya karena perangkatnya terdaftar.
        $gagalPush = [];

        User::query()
            ->where('role', '!=', 'customer')
            ->get()
            ->filter(fn (User $admin): bool => $admin->role->punya('sales') || $admin->role->punya('katalog'))
            ->each(function (User $admin) use ($judul, $isi, $url, &$gagalPush): void {
                $hasil = self::ke($admin, $judul, $isi, $url);

                if ($hasil['push'] === 0) {
                    $gagalPush[] = $admin;
                }
            });

        if ($gagalPush === [] || ! SakelarNotifikasi::kirimAktif('push_surel_cadangan')) {
            return;
        }

        // Bila Admin email diisi di Setting → Email (SMTP), semua surel
        // cadangan diarahkan ke alamat itu — bukan ke akun panel masing-masing
        // yang jarang dibuka. Bila kosong, perilaku lama dipertahankan:
        // kirim ke email akun panel yang push-nya gagal.
        $tujuan = self::tujuanCadangan();

        if ($tujuan !== []) {
            self::kirimSurel($tujuan, $judul, $isi, $url);

            return;
        }

        foreach ($gagalPush as $admin) {
            self::kirimSurel($admin->email, $judul, $isi, $url, $admin->name);
        }
    }

    /**
     * Alamat surel cadangan dari pengaturan `admin_email`.
     *
     * @return array<int, string>
     */
    private static function tujuanCadangan(): array
    {
        return collect(explode(',', (string) Pengaturan::instance()->teks('admin_email', '')))
            ->map(fn (string $s) => trim($s))
            ->filter(fn (string $s) => SurelAman::valid($s))
            ->unique(fn (string $s) => mb_strtolower($s))
            ->values()
            ->all();
    }

    /** @param  string|array<int, string>  $tujuan */
    private static function kirimSurel(
        string|array $tujuan,
        string $judul,
        string $isi,
        string $url = '',
        ?string $nama = null,
    ): void {
        $daftar = is_array($tujuan)
            ? array_values(array_filter($tujuan, fn (string $e) => SurelAman::valid($e)))
            : (SurelAman::valid($tujuan) ? [$tujuan] : []);

        if ($daftar === []) {
            return;
        }

        // Antrean: mengirim surel di tengah permintaan membuat halaman menunggu
        // SMTP. Notifikasi yang datang terlambat jauh lebih baik daripada
        // halaman yang ikut tertahan.
        $subjek = '[Panel] '.$judul;
        $log = LogSurel::mulai(
            'push-cadangan:'.(string) Str::uuid(),
            'push_cadangan',
            $daftar,
            $subjek,
        );

        try {
            Mail::raw(
                $isi.PHP_EOL.PHP_EOL.'Buka panel: '.url($url !== '' ? $url : '/admin'),
                function ($pesan) use ($daftar, $subjek, $nama): void {
                    $pesan->to($daftar, $nama)
                        ->subject($subjek);
                },
            );
            LogSurel::terkirim($log);
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);
            Log::warning('Surel cadangan notifikasi push gagal', ['sebab' => $e->getMessage()]);

            throw $e;
        }
    }
}
