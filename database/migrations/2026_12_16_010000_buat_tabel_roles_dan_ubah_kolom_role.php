<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BAWAAN = [
        ['customer', 'Customer', [], true],
        ['sales', 'Sales', ['sales'], true],
        ['admin', 'Admin', ['sales', 'katalog', 'konten'], true],
        ['super_admin', 'Super Admin', ['sales', 'katalog', 'konten', 'situs', 'blokir', 'akun'], true],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 50)->unique();
                $table->string('name', 80);
                $table->json('permissions')->nullable();
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        $sekarang = now();
        foreach (self::BAWAAN as [$slug, $name, $izins, $sistem]) {
            if (! DB::table('roles')->where('slug', $slug)->exists()) {
                DB::table('roles')->insert([
                    'slug' => $slug,
                    'name' => $name,
                    'permissions' => json_encode($izins),
                    'is_system' => $sistem,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }
        }

        // Peran kini berasal dari tabel roles, jadi kolom users.role tidak lagi
        // dibatasi ENUM empat nilai.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(50) NOT NULL DEFAULT 'customer'");
        } else {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role', 50)->default('customer')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE `users` SET `role` = 'customer' WHERE `role` NOT IN ('customer','sales','admin','super_admin')");
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('customer','sales','admin','super_admin') NOT NULL DEFAULT 'customer'");
        } else {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['customer', 'sales', 'admin', 'super_admin'])->default('customer')->change();
            });
        }

        Schema::dropIfExists('roles');
    }
};
