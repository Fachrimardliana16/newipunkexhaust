<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Galeri mandiri, tidak lagi bergantung pada produk.
 *
 * Item galeri menyimpan salinan jalur foto produk yang sudah ada sebagai isi
 * awal; setelah itu admin mengelola galeri dari menunya sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path');
            $table->string('thumb_path')->nullable();
            $table->string('card_path')->nullable();
            $table->string('og_path')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'display_order']);
        });

        \App\Support\GaleriAwal::isiDariProduk();
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
