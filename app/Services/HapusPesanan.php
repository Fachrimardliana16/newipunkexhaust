<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus satu pesanan beserta seluruh turunannya.
 *
 * Dipakai oleh panel admin (khusus Super Admin) dan perintah artisan
 * `iksan:hapus-pesanan`. Stok yang ditahan pesanan dilepas lebih dahulu supaya
 * stok tersedia tidak berkurang selamanya:
 *
 *   - Completed: barang kembali ke gudang — stock_quantity ditambah dan
 *     sold_count dikurangi.
 *   - Shipped: barang sudah keluar gudang — stock_quantity dan reserved
 *     dikurangi, karena saat status Shipped keduanya masih memuat jumlah ini.
 *   - Pending/Paid/Processing: hanya tahanan (reserved_quantity) yang dilepas.
 *   - Cancelled: stok sudah dilepas saat pembatalan, tidak disentuh lagi.
 */
class HapusPesanan
{
    public function hapus(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->loadMissing(['items', 'payments']);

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
    }
}
