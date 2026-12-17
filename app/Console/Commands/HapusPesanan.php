<?php

namespace App\Console\Commands;

use App\Enums\StatusPesanan;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus pesanan tertentu beserta data terkait.
 *
 * Dipakai untuk membersihkan data uji sebelum serah terima. Stok yang masih
 * ditahan dilepas, dan pesanan selesai/dikirim dikembalikan sesuai keadaan
 * stoknya. Bukan untuk operasi harian — administrasi pesanan biasa cukup
 * memakai pembatalan.
 */
class HapusPesanan extends Command
{
    protected $signature = 'iksan:hapus-pesanan
                            {nomor* : Nomor pesanan yang dihapus}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hapus pesanan uji beserta item, pembayaran, riwayat, log email, dan lepaskan stoknya';

    public function handle(): int
    {
        $nomor = array_values(array_filter(array_map('trim', (array) $this->argument('nomor'))));

        if ($nomor === []) {
            $this->error('Sebutkan minimal satu nomor pesanan.');

            return self::FAILURE;
        }

        if (! $this->option('force')
            && ! $this->confirm('Hapus pesanan '.implode(', ', $nomor).' beserta data terkait?', false)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $dihapus = 0;
        $tidakAda = [];

        foreach ($nomor as $satu) {
            $order = Order::query()->where('order_number', $satu)->first();

            if ($order === null) {
                $tidakAda[] = $satu;

                continue;
            }

            DB::transaction(function () use ($order): void {
                $order->load(['items', 'payments']);

                foreach ($order->items as $item) {
                    if ($item->product_variant_id === null) {
                        continue;
                    }

                    $varian = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);

                    if ($varian === null) {
                        continue;
                    }

                    if ($order->status === StatusPesanan::Completed) {
                        $varian->stock_quantity = (int) $varian->stock_quantity + (int) $item->quantity;

                        DB::table('products')
                            ->where('id', $item->product_id)
                            ->where('sold_count', '>', 0)
                            ->update(['sold_count' => DB::raw('CASE WHEN sold_count >= '.(int) $item->quantity.' THEN sold_count - '.(int) $item->quantity.' ELSE 0 END')]);
                    } elseif ($order->status === StatusPesanan::Shipped) {
                        $varian->stock_quantity = max(0, (int) $varian->stock_quantity - (int) $item->quantity);
                        $varian->reserved_quantity = max(0, (int) $varian->reserved_quantity - (int) $item->quantity);
                    } elseif ($order->status->menahanStok()) {
                        $varian->reserved_quantity = max(0, (int) $varian->reserved_quantity - (int) $item->quantity);
                    }

                    $varian->save();
                }

                if ($order->coupon_id !== null && $order->status !== StatusPesanan::Cancelled) {
                    DB::table('coupons')
                        ->where('id', $order->coupon_id)
                        ->where('used_count', '>', 0)
                        ->update(['used_count' => DB::raw('CASE WHEN used_count >= 1 THEN used_count - 1 ELSE 0 END')]);
                }

                foreach ($order->payments as $pembayaran) {
                    if (filled($pembayaran->proof_path)) {
                        Storage::disk('local')->delete($pembayaran->proof_path);
                    }
                }

                EmailLog::query()->where('order_id', $order->id)->delete();
                $order->delete();
            });

            $this->info('Dihapus: '.$satu);
            $dihapus++;
        }

        if ($tidakAda !== []) {
            $this->warn('Tidak ditemukan: '.implode(', ', $tidakAda));
        }

        $this->info('Selesai: '.$dihapus.' pesanan dihapus.');

        return self::SUCCESS;
    }
}
