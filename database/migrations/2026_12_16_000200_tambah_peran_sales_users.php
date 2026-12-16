<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('customer','sales','admin','super_admin') NOT NULL DEFAULT 'customer'");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['customer', 'sales', 'admin', 'super_admin'])
                ->default('customer')
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('customer','admin','super_admin') NOT NULL DEFAULT 'customer'");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['customer', 'admin', 'super_admin'])
                ->default('customer')
                ->change();
        });
    }
};
