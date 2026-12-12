<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemilik KOL untuk kupon.
 *
 * Kupon yang sama dapat dipakai banyak orang lewat tautan berbagi. Supaya
 * kinerja tiap KOL dapat dilihat, kupon perlu tahu siapa yang membagikannya —
 * tanpa itu, kode KOL-A dan KOL-B yang menunjuk kupon yang sama tidak dapat
 * dibedakan di laporan.
 *
 * Kolom baru sengaja nullable. Baris kupon yang sudah ada tidak punya pemilik
 * dan tetap sah; kupon lama tinggal berjalan seperti sekarang sampai
 * pemiliknya diisi. Membuat kolom ini NOT NULL akan menggagalkan migrasi pada
 * basis data yang sudah berisi kupon.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('coupons', 'kol_nama')) {
            Schema::table('coupons', function (Blueprint $table): void {
                $table->string('kol_nama', 120)->nullable()->after('code');
                $table->string('kol_slug', 120)->nullable()->after('kol_nama');
                $table->string('kol_kontak', 120)->nullable()->after('kol_slug');
            });
        }

        // Slug unik hanya untuk baris yang punya slug. MySQL/MariaDB tidak
        // mendukung indeks parsial, tetapi indeks unik biasa sudah memperlakukan
        // NULL sebagai nilai berbeda — jadi baris tanpa pemilik tetap boleh
        // banyak dan semantiknya sama di SQLite maupun MariaDB.
        $sudahAda = collect(Schema::getIndexes('coupons'))
            ->contains(fn (array $indeks): bool => $indeks['name'] === 'coupons_kol_slug_unique');

        if (! $sudahAda) {
            Schema::table('coupons', function (Blueprint $table): void {
                $table->unique('kol_slug', 'coupons_kol_slug_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('coupons', 'kol_nama')) {
            return;
        }

        $punyaIndeks = collect(Schema::getIndexes('coupons'))
            ->contains(fn (array $indeks): bool => $indeks['name'] === 'coupons_kol_slug_unique');

        Schema::table('coupons', function (Blueprint $table) use ($punyaIndeks): void {
            if ($punyaIndeks) {
                $table->dropUnique('coupons_kol_slug_unique');
            }

            $table->dropColumn(['kol_nama', 'kol_slug', 'kol_kontak']);
        });
    }
};
