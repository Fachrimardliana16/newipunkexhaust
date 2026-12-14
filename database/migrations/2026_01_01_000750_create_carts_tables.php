<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Idempoten: migrasi ini pernah bernomor 000600 sebelum dipindah ke
        // setelah coupons. Basis data yang sudah menjalankan versi lama tetap
        // punya tabelnya, dan tanpa penjaga ini migrasi baru gagal.
        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('session_id')->nullable();
                $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index('user_id', 'idx_carts_user');
                $table->index('session_id', 'idx_carts_sesi');
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->cascadeOnDelete();
                $table->unsignedInteger('quantity');
                $table->timestamps();

                // Satu baris per varian dalam satu keranjang. Mencegah duplikat
                // saat keranjang tamu digabungkan ke akun.
                $table->unique(['cart_id', 'product_variant_id'], 'idx_cart_item_unik');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
