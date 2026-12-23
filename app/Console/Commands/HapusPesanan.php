<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\HapusPesanan as LayananHapusPesanan;
use Illuminate\Console\Command;

/**
 * Menghapus pesanan tertentu beserta data terkait.
 *
 * Dipakai untuk membersihkan data uji sebelum serah terima. Stok yang masih
 * ditahan dilepas, dan pesanan selesai/dikirim dikembalikan sesuai keadaan
 * stoknya lewat App\Services\HapusPesanan, jalur yang sama dengan tombol hapus
 * di panel admin.
 */
class HapusPesanan extends Command
{
    protected $signature = 'iksan:hapus-pesanan
                            {nomor* : Nomor pesanan yang dihapus}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hapus pesanan uji beserta item, pembayaran, riwayat, log email, dan lepaskan stoknya';

    public function handle(LayananHapusPesanan $layanan): int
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

            $layanan->hapus($order);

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
