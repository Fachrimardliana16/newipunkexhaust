<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus keranjang yang ditinggalkan (abandoned carts) beserta itemnya.
 *
 * Keranjang tidak pernah menahan stok — stok baru ditahan saat pesanan dibuat —
 * dan pesanan tidak merujuk balik ke keranjang. Jadi menghapus barisnya tidak
 * memerlukan pemulihan apa pun. Dipakai untuk membersihkan data uji sebelum
 * pengujian pembelian atau serah terima.
 */
class BersihkanKeranjang extends Command
{
    protected $signature = 'iksan:bersihkan-keranjang
                            {--hari= : Hanya hapus keranjang yang tidak diperbarui lebih dari N hari}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hapus data abandoned carts (carts dan cart_items)';

    public function handle(): int
    {
        $hari = $this->option('hari');

        $query = Cart::query();

        if ($hari !== null) {
            if (! is_numeric($hari) || (int) $hari < 0) {
                $this->error('Nilai --hari harus berupa angka nol atau lebih.');

                return self::FAILURE;
            }

            $query->where('updated_at', '<=', now()->subDays((int) $hari));
        }

        $id = (clone $query)->pluck('id');
        $jumlahKeranjang = $id->count();
        $jumlahItem = DB::table('cart_items')->whereIn('cart_id', $id)->count();

        if ($jumlahKeranjang === 0) {
            $this->info('Tidak ada keranjang untuk dihapus.');

            return self::SUCCESS;
        }

        if (! $this->option('force')
            && ! $this->confirm(
                'Hapus '.$jumlahKeranjang.' keranjang dan '.$jumlahItem.' item dari basis data '
                .config('database.default').'?',
                false,
            )) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($id): void {
            DB::table('cart_items')->whereIn('cart_id', $id)->delete();
            Cart::query()->whereIn('id', $id)->delete();
        });

        $this->info('Selesai: '.$jumlahKeranjang.' keranjang dan '.$jumlahItem.' item dihapus.');

        return self::SUCCESS;
    }
}
