<?php

namespace Database\Seeders;

use App\Support\GaleriAwal;
use Illuminate\Database\Seeder;

/** Mengisi galeri dari foto utama produk setelah DataTokoSeeder berjalan. */
class GaleriSeeder extends Seeder
{
    public function run(): void
    {
        $jumlah = GaleriAwal::isiDariProduk();

        $this->command?->info('GaleriSeeder: '.$jumlah.' item galeri.');
    }
}
