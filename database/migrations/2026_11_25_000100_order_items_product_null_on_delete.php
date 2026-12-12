<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Produk boleh dihapus walau pernah dipesan.
 *
 * Baris pesanan sudah menyimpan snapshot nama produk, varian, SKU, harga,
 * dan berat. Yang tersisa hanyalah foreign key `product_id` yang menahan
 * penghapusan; setelah dibuat nullable, database akan mengosongkannya
 * (NULL) ketika produk dihapus, sementara riwayat pesanan tetap utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }
};
