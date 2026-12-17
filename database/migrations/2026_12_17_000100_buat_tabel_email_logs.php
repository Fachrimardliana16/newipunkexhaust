<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat pengiriman email.
 *
 * Sebelumnya kegagalan SMTP hanya muncul di berkas log server, sehingga admin
 * tidak tahu email konfirmasi pembeli gagal — misalnya karena batas kirim
 * harian hosting — dan tidak dapat menjelaskannya kepada pembeli. Tabel ini
 * menyimpan satu baris per email logis (dengan kunci tetap agar percobaan
 * ulang memperbarui baris yang sama) beserta penyebab kegagalannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('kunci', 191)->unique();
            $table->string('jenis', 40)->index();
            $table->string('kejadian', 40)->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->text('penerima');
            $table->text('subjek')->nullable();
            $table->string('status', 20)->default('mengirim')->index();
            $table->unsignedSmallInteger('percobaan')->default(0);
            $table->string('sebab', 40)->nullable();
            $table->text('galat')->nullable();
            $table->timestamp('terkirim_pada')->nullable();
            $table->timestamp('gagal_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
