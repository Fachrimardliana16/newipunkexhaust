<?php

namespace App\Console\Commands;

use App\Enums\PeranPengguna;
use App\Enums\StatusPesanan;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductLike;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus data demo hasil seeder dari basis data produksi:
 * pesanan/pelanggan/pesan kontak beralamat domain contoh (.test, .invalid,
 * .example, example.com/org/net), serta opsional akun panel demo.
 *
 * Aman dijalankan berulang kali. Stok tertahan pada pesanan yang dihapus
 * dikembalikan lebih dahulu supaya stok tersedia tidak berkurang selamanya.
 */
class BersihkanDataDemo extends Command
{
    protected $signature = 'iksan:bersihkan-demo
                            {--admin : Juga hapus akun panel demo (peran admin/super_admin dengan email domain contoh)}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hapus pesanan, pelanggan, dan pesan kontak demo (domain email contoh) dari basis data';

    public function handle(): int
    {
        $hapusAdmin = (bool) $this->option('admin');

        if (! $this->option('force')
            && ! $this->confirm('Hapus data demo dari basis data '.config('database.default').'?', false)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $hitungan = [
            'pesanan' => 0,
            'pelanggan' => 0,
            'akun panel' => 0,
            'pesan kontak' => 0,
        ];

        DB::transaction(function () use (&$hitungan, $hapusAdmin): void {
            // 1. Pesanan demo (tamu maupun milik akun demo).
            Order::query()
                ->with(['items', 'user', 'coupon'])
                ->chunkById(100, function ($orders) use (&$hitungan): void {
                    foreach ($orders as $order) {
                        $email = $order->user?->email ?? $order->guest_email;

                        if (! $this->emailDemo($email)) {
                            continue;
                        }

                        if ($order->status->menahanStok()) {
                            foreach ($order->items as $item) {
                                if ($item->product_variant_id === null) {
                                    continue;
                                }

                                $varian = ProductVariant::query()->find($item->product_variant_id);

                                if ($varian !== null) {
                                    $varian->reserved_quantity = max(
                                        0,
                                        (int) $varian->reserved_quantity - (int) $item->quantity,
                                    );
                                    $varian->save();
                                }
                            }
                        }

                        if ($order->coupon_id !== null) {
                            $kupon = Coupon::query()->find($order->coupon_id);

                            if ($kupon !== null && (int) $kupon->used_count > 0) {
                                $kupon->used_count = max(0, (int) $kupon->used_count - 1);
                                $kupon->save();
                            }
                        }

                        $order->delete();
                        $hitungan['pesanan']++;
                    }
                });

            // 2. Pelanggan demo.
            User::query()
                ->where('role', PeranPengguna::Customer->value)
                ->orderBy('id')
                ->each(function (User $user) use (&$hitungan): void {
                    if (! $this->emailDemo($user->email)) {
                        return;
                    }

                    ProductLike::query()->where('user_id', $user->id)->delete();
                    $user->delete();
                    $hitungan['pelanggan']++;
                });

            // 3. Akun panel demo. Hanya bila masih tersisa minimal satu akun
            //    panel sah sesudahnya, supaya admin tidak terkunci.
            if ($hapusAdmin) {
                $kandidat = User::query()
                    ->whereIn('role', [PeranPengguna::Sales->value, PeranPengguna::Admin->value, PeranPengguna::SuperAdmin->value])
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (User $u): bool => $this->emailDemo($u->email));

                $sisaSah = User::query()
                    ->whereIn('role', [PeranPengguna::Sales->value, PeranPengguna::Admin->value, PeranPengguna::SuperAdmin->value])
                    ->get()
                    ->reject(fn (User $u): bool => $this->emailDemo($u->email))
                    ->count();

                if ($kandidat->isNotEmpty() && $sisaSah === 0) {
                    $this->warn('Akun panel demo dilewati: tidak ada akun panel non-demo yang tersisa. Buat akun admin asli lebih dahulu.');
                } else {
                    foreach ($kandidat as $admin) {
                        ProductLike::query()->where('user_id', $admin->id)->delete();
                        $admin->delete();
                        $hitungan['akun panel']++;
                    }
                }
            }

            // 4. Pesan kontak demo.
            ContactMessage::query()
                ->orderBy('id')
                ->each(function (ContactMessage $pesan) use (&$hitungan): void {
                    if (! $this->emailDemo($pesan->email)) {
                        return;
                    }

                    $pesan->delete();
                    $hitungan['pesan kontak']++;
                });
        });

        $this->info(sprintf(
            'Selesai: %d pesanan, %d pelanggan, %d akun panel, %d pesan kontak demo dihapus.',
            $hitungan['pesanan'],
            $hitungan['pelanggan'],
            $hitungan['akun panel'],
            $hitungan['pesan kontak'],
        ));

        return self::SUCCESS;
    }

    private function emailDemo(?string $email): bool
    {
        $email = strtolower(trim((string) $email));

        if ($email === '' || ! str_contains($email, '@')) {
            return false;
        }

        $domain = substr($email, strrpos($email, '@') + 1);

        foreach (['.test', '.invalid', '.localhost', '.example'] as $akhiran) {
            if (str_ends_with($domain, $akhiran)) {
                return true;
            }
        }

        return in_array($domain, ['example.com', 'example.org', 'example.net', 'localhost'], true);
    }
}
