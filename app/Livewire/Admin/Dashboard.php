<?php

namespace App\Livewire\Admin;

use App\Enums\StatusPesanan;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Pembayaran\KlienPaypal;
use App\Support\KomponenPengaturan;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;

#[Layout('layouts.admin')]
class Dashboard extends KomponenAdmin
{
    public function render(): View
    {
        $pengguna = auth()->user();
        $peran = $pengguna?->role;

        $bolehPenjualan = $peran?->punya('sales') ?? false;
        $bolehKatalog = $peran?->punya('katalog') ?? false;
        $superAdminPanel = $peran?->punya('situs') ?? false;

        $hariIni = now()->startOfDay();
        $bulanIni = now()->startOfMonth();

        $pesananHariIni = 0;
        $pendapatanHariIni = 0.0;
        $menungguProses = 0;
        $seri = collect();
        $maksNilai = 1.0;
        $terbaru = collect();
        $terlaris = collect();

        if ($bolehPenjualan) {
            $pesananHariIni = Order::query()->where('created_at', '>=', $hariIni)->count();

            $pendapatanHariIni = (float) Order::query()
                ->where('created_at', '>=', $hariIni)
                ->whereIn('status', StatusPesanan::valuesPendapatan())
                ->sum('grand_total');

            $menungguProses = Order::query()
                ->whereIn('status', [StatusPesanan::Paid->value, StatusPesanan::Processing->value])
                ->count();

            // Grafik 30 hari. Satu kueri agregat, bukan 30 kueri terpisah.
            $grafik = Order::query()
                ->selectRaw('date(created_at) as hari, count(*) as jumlah, sum(grand_total) as nilai')
                ->where('created_at', '>=', now()->subDays(29)->startOfDay())
                ->whereIn('status', StatusPesanan::valuesPendapatan())
                ->groupBy('hari')
                ->orderBy('hari')
                ->get()
                ->keyBy('hari');

            $seri = collect(range(29, 0))->map(function (int $mundur) use ($grafik): array {
                $tanggal = now()->subDays($mundur)->format('Y-m-d');
                $baris = $grafik->get($tanggal);

                return [
                    'tanggal' => $tanggal,
                    'label' => now()->subDays($mundur)->format('d/m'),
                    'jumlah' => (int) ($baris->jumlah ?? 0),
                    'nilai' => (float) ($baris->nilai ?? 0),
                ];
            });

            $maksNilai = max(1.0, (float) $seri->max('nilai'));

            $terbaru = Order::query()
                ->with('items')
                ->latest('created_at')
                ->take(10)
                ->get();

            $terlaris = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.created_at', '>=', $bulanIni)
                ->whereIn('orders.status', StatusPesanan::valuesPendapatan())
                ->selectRaw('order_items.product_name as nama, sum(order_items.quantity) as terjual, sum(order_items.subtotal) as nilai')
                ->groupBy('order_items.product_name')
                ->orderByDesc('terjual')
                ->limit(5)
                ->get();
        }

        $stokMenipis = 0;

        if ($bolehPenjualan || $bolehKatalog) {
            $ambangStok = (int) Pengaturan::instance()->angka('low_stock_threshold', 3);

            $stokMenipis = ProductVariant::query()
                ->where('is_active', true)
                ->whereRaw('(stock_quantity - reserved_quantity) <= ?', [$ambangStok])
                ->count();
        }

        // Peringatan yang berasal dari data nyata, bukan daftar tetap.
        $peringatan = [];

        // Sebagian modul yang dituju peringatan ini belum dibangun. Memanggil
        // route() untuk rute yang tidak ada melempar pengecualian, dan seluruh
        // dashboard gagal render — peringatan yang seharusnya membantu justru
        // mematikan halaman. Arahkan ke dashboard bila rutenya belum ada.
        $rute = fn (string $nama, array $parameter = []): string => Route::has($nama)
            ? route($nama, $parameter)
            : route('admin.dashboard');

        if ($bolehPenjualan) {
            $pendingTua = Order::query()
                ->where('status', StatusPesanan::Pending->value)
                ->where('created_at', '<=', now()->subDay())
                ->count();

            if ($pendingTua > 0) {
                $peringatan[] = [
                    'nada' => 'warn',
                    'teks' => __('site.msg.dashboard.pesanan_belum_bayar', ['jumlah' => $pendingTua]),
                    'rute' => $rute('admin.orders.index', ['status' => 'pending']),
                ];
            }

            $pesanBaru = ContactMessage::query()->belumDibaca()->count();

            if ($pesanBaru > 0) {
                $peringatan[] = [
                    'nada' => 'steel',
                    'teks' => __('site.msg.dashboard.pesan_belum_dibaca', ['jumlah' => $pesanBaru]),
                    'rute' => $rute('admin.messages.index'),
                ];
            }

            $emailGagal = EmailLog::query()
                ->where('status', EmailLog::STATUS_GAGAL)
                ->where('created_at', '>=', now()->subDays(7))
                ->count();

            if ($emailGagal > 0) {
                $peringatan[] = [
                    'nada' => 'danger',
                    'teks' => $emailGagal.' email(s) failed to send in the last 7 days. Open the Email Log to see why and what to tell the customer.',
                    'rute' => $rute('admin.emails.index'),
                ];
            }
        }

        if ($bolehKatalog) {
            $tanpaGambar = Product::query()->doesntHave('media')->count();

            if ($tanpaGambar > 0) {
                $peringatan[] = [
                    'nada' => 'warn',
                    'teks' => __('site.msg.dashboard.produk_tanpa_gambar', ['jumlah' => $tanpaGambar]),
                    'rute' => $rute('admin.products.index'),
                ];
            }
        }

        // ── Kelengkapan pengaturan penting ────────────────────────────
        //
        // Peringatan ini dulu hanya memeriksa nomor WhatsApp, padahal masalah
        // yang sama berlaku untuk semua pengaturan yang membuat fitur situs
        // berhenti bekerja tanpa suara: nama toko kosong, email kontak kosong,
        // SMTP belum diisi, dan kredensial PayPal masih placeholder. Semuanya
        // ditampilkan sebagai satu daftar yang menautkan langsung ke tab
        // pengaturannya.

        $toko = Pengaturan::instance();
        $kosong = fn (string $kunci): bool => trim((string) $toko->teks($kunci, '')) === '';

        // Nama toko punya cadangan dari terjemahan, jadi accessor tidak pernah
        // kosong. Yang diperiksa nilai tersimpannya, karena nama cadangan itu
        // bukan pilihan admin.
        if ($superAdminPanel && KomponenPengaturan::mentah('site_name') === null) {
            $peringatan[] = [
                'nada' => 'danger',
                'teks' => __('site.msg.dashboard.site_name_belum'),
                'rute' => $rute('admin.settings.index', ['tab' => 'identity']),
            ];
        }

        if ($superAdminPanel && $kosong('whatsapp_number')) {
            $peringatan[] = [
                'nada' => 'danger',
                'teks' => __('site.msg.dashboard.wa_belum'),
                'rute' => $rute('admin.settings.index', ['tab' => 'contact']),
            ];
        }

        if ($superAdminPanel && $kosong('contact_email')) {
            $peringatan[] = [
                'nada' => 'warn',
                'teks' => __('site.msg.dashboard.contact_email_belum'),
                'rute' => $rute('admin.settings.index', ['tab' => 'contact']),
            ];
        }

        // Nilai efektif, bukan nilai mentah: SMTP dari .env tetap dihitung
        // sudah terisi karena KonfigurasiMail hanya menimpa yang tidak kosong.
        if ($superAdminPanel && config('mail.default') === 'smtp' && trim((string) config('mail.mailers.smtp.host')) === '') {
            $peringatan[] = [
                'nada' => 'danger',
                'teks' => __('site.msg.dashboard.mail_belum'),
                'rute' => $rute('admin.settings.index', ['tab' => 'email']),
            ];
        }

        $modeBayar = (string) $toko->teks('payment_mode', 'manual');

        if ($superAdminPanel && in_array($modeBayar, ['paypal', 'both'], true)) {
            $klienPaypal = app(KlienPaypal::class);

            // Kredensial PayPal ditandai terenkripsi, dan Pembaca sengaja tidak
            // pernah memuat baris terenkripsi ke cache publiknya. Pemeriksaan
            // membaca pasangan aktif (sandbox/live) lewat KlienPaypal.
            if (! $klienPaypal->kredensialSiap()) {
                $peringatan[] = [
                    'nada' => 'danger',
                    'teks' => __('site.msg.dashboard.paypal_kredensial_belum'),
                    'rute' => $rute('admin.settings.index', ['tab' => 'payment']),
                ];
            }

            if ($klienPaypal->idWebhook() === '') {
                $peringatan[] = [
                    'nada' => 'warn',
                    'teks' => __('site.msg.dashboard.paypal_webhook_belum'),
                    'rute' => $rute('admin.settings.index', ['tab' => 'payment']),
                ];
            }

            if (app()->environment('production') && $klienPaypal->mode() !== 'live') {
                $peringatan[] = [
                    'nada' => 'danger',
                    'teks' => 'PayPal is still in sandbox mode in production. Switch to live mode before accepting real payments.',
                    'rute' => $rute('admin.settings.index', ['tab' => 'payment']),
                ];
            }
        }

        $kartu = [];

        if ($bolehPenjualan) {
            if ($pesananHariIni > 0) {
                $kartu[] = ['label' => __('site.msg.dashboard.pesanan_hari_ini'), 'nilai' => (string) $pesananHariIni, 'ikon' => 'receipt'];
            }
            if ($pendapatanHariIni > 0) {
                $kartu[] = ['label' => "Today's revenue", 'nilai' => dolar($pendapatanHariIni), 'ikon' => 'chart'];
            }
            if ($menungguProses > 0) {
                $kartu[] = ['label' => 'Awaiting processing', 'nilai' => (string) $menungguProses, 'ikon' => 'box'];
            }
        }

        if (($bolehPenjualan || $bolehKatalog) && $stokMenipis > 0) {
            $kartu[] = ['label' => __('site.msg.dashboard.stok_menipis'), 'nilai' => (string) $stokMenipis, 'ikon' => 'alert'];
        }

        return view('livewire.admin.dashboard', [
            'judul' => 'Dashboard',
            'bagian' => 'Overview',
            'bolehPenjualan' => $bolehPenjualan,
            'kartu' => $kartu,
            'seri' => $seri,
            'maksNilai' => $maksNilai,
            'terbaru' => $terbaru,
            'terlaris' => $terlaris,
            'peringatan' => $peringatan,
        ])->layout('layouts.admin', ['judul' => 'Dashboard', 'bagian' => 'Overview']);
    }
}
